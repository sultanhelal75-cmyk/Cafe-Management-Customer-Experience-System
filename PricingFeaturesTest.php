<?php

namespace Tests\Feature;

use App\Services\OrderService;
use App\Services\PricingService;
use App\Support\Money;
use Tests\CafeTestCase;

class PricingFeaturesTest extends CafeTestCase
{
    public function test_item_quantity_addon_quantity_vat_and_coupon_math(): void
    {
        $item = $this->product(['price' => '250.00', 'vat_rate' => '5.00']);
        $addon = $this->extra(['extra_price' => '60.00']);
        $item->addOns()->attach($addon);
        $this->coupon();
        $data = $this->payload($item, ['coupon_code' => 'save10', 'items' => [['menu_item_id' => $item->id, 'quantity' => 2, 'addons' => [['add_on_id' => $addon->id, 'quantity' => 2]]]]]);
        $q = app(PricingService::class)->quote($data);
        $this->assertSame('740.00', $q['subtotal']);
        $this->assertSame('74.00', $q['discount_amount']);
        $this->assertSame('33.30', $q['vat_amount']);
        $this->assertSame('699.30', $q['total']);
    }

    public function test_mixed_vat_rates_and_discount_allocate_exactly(): void
    {
        $a = $this->product(['price' => '100.00', 'vat_rate' => '5.00']);
        $b = $this->product(['price' => '200.00', 'vat_rate' => '10.00']);
        $this->coupon();
        $q = app(PricingService::class)->quote($this->payload($a, ['coupon_code' => 'SAVE10', 'items' => [['menu_item_id' => $a->id, 'quantity' => 1], ['menu_item_id' => $b->id, 'quantity' => 1]]]));
        $this->assertSame('22.50', $q['vat_amount']);
        $this->assertSame('292.50', $q['total']);
        $this->assertSame(3000, array_sum(array_map(fn ($l) => Money::minor($l['discount_amount']), $q['lines'])));
    }

    public function test_fractional_cent_discount_rounding_is_deterministic(): void
    {
        $a = $this->product(['price' => '0.05', 'vat_rate' => '0']);
        $b = $this->product(['price' => '0.05', 'vat_rate' => '0']);
        $this->coupon();
        $q = app(PricingService::class)->quote($this->payload($a, ['coupon_code' => 'SAVE10', 'items' => [['menu_item_id' => $a->id, 'quantity' => 1], ['menu_item_id' => $b->id, 'quantity' => 1]]]));
        $this->assertSame('0.01', $q['discount_amount']);
        $this->assertSame('0.09', $q['total']);
        $this->assertSame('0.01', $q['lines'][0]['discount_amount']);
    }

    public function test_zero_vat_is_supported(): void
    {
        $q = app(PricingService::class)->quote($this->payload($this->product(['vat_rate' => '0'])));
        $this->assertSame('0.00', $q['vat_amount']);
        $this->assertSame('100.00', $q['total']);
    }

    public function test_client_total_is_not_accepted(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff())->postJson('/counter/orders', $this->payload($item, ['total' => '0.01']))->assertUnprocessable()->assertJsonValidationErrors('total');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_unknown_or_disallowed_addon_cannot_be_purchased(): void
    {
        $item = $this->product();
        $addon = $this->extra();
        $this->actingAs($this->staff())->postJson('/orders/quote', $this->payload($item, ['items' => [['menu_item_id' => $item->id, 'quantity' => 1, 'addons' => [['add_on_id' => $addon->id, 'quantity' => 1]]]]]))->assertUnprocessable();
    }

    public function test_disabled_and_duplicate_addons_are_rejected(): void
    {
        $item = $this->product();
        $addon = $this->extra(['is_available' => false]);
        $item->addOns()->attach($addon);
        $this->actingAs($this->staff());
        $line = ['menu_item_id' => $item->id, 'quantity' => 1, 'addons' => [['add_on_id' => $addon->id, 'quantity' => 1]]];
        $this->postJson('/orders/quote', $this->payload($item, ['items' => [$line]]))->assertUnprocessable();
        $addon->update(['is_available' => true]);
        $line['addons'][] = $line['addons'][0];
        $this->postJson('/orders/quote', $this->payload($item, ['items' => [$line]]))->assertUnprocessable();
    }

    public function test_unavailable_product_or_combo_cannot_be_ordered(): void
    {
        $a = $this->product();
        $b = $this->product();
        $combo = $this->combo($a, $b);
        $b->setAvailability(false);
        $this->actingAs($this->staff());
        foreach ([$b, $combo] as $item) {
            $this->postJson('/counter/orders', $this->payload($item))->assertUnprocessable();
        }$this->assertDatabaseCount('orders', 0);
    }

    public function test_quote_does_not_consume_coupon_or_create_order(): void
    {
        $p = $this->coupon();
        $this->actingAs($this->staff())->postJson('/orders/quote', $this->payload($this->product(), ['coupon_code' => $p->code]))->assertOk();
        $this->assertSame(0, $p->fresh()->times_used);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_snapshots_survive_catalog_and_promotion_changes(): void
    {
        $item = $this->product();
        $addon = $this->extra();
        $item->addOns()->attach($addon);
        $coupon = $this->coupon();
        $order = app(OrderService::class)->create($this->payload($item, ['coupon_code' => $coupon->code, 'items' => [['menu_item_id' => $item->id, 'quantity' => 1, 'addons' => [['add_on_id' => $addon->id, 'quantity' => 1]]]]]), $this->staff());
        $item->updatePrice('800.00', '20.00');
        $addon->updatePrice('99.00');
        $coupon->update(['discount_percent' => '50.00']);
        $order = $order->fresh('items.addOns');
        $this->assertSame('113.40', $order->total);
        $this->assertSame('100.00', $order->items[0]->unit_price);
        $this->assertSame('20.00', $order->items[0]->addOns[0]->unit_price);
        $this->assertSame($order->total, $order->calculateTotal());
    }

    public function test_negative_or_zero_quantities_are_rejected(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff());
        foreach ([0, -1, 51] as $qty) {
            $this->postJson('/counter/orders', $this->payload($item, ['items' => [['menu_item_id' => $item->id, 'quantity' => $qty]]]))->assertUnprocessable();
        }
    }

    public function test_hundred_percent_discount_cannot_create_negative_tax_or_total(): void
    {
        $p = $this->coupon(['discount_percent' => '100.00']);
        $q = app(PricingService::class)->quote($this->payload($this->product(), ['coupon_code' => $p->code]));
        $this->assertSame('0.00', $q['total']);
        $this->assertSame('0.00', $q['vat_amount']);
    }
}
