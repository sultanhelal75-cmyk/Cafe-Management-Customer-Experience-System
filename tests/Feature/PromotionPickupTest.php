<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderService;
use App\Services\PricingService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\CafeTestCase;

class PromotionPickupTest extends CafeTestCase
{
    public function test_best_eligible_happy_hour_is_automatic_and_does_not_stack(): void
    {
        $this->happy(['discount_percent' => '10.00']);
        $this->happy(['discount_percent' => '20.00']);
        $this->happy(['discount_percent' => '50.00', 'minimum_spend' => '999.00']);
        $q = app(PricingService::class)->quote($this->payload($this->product()));
        $this->assertSame('20.00', $q['discount_amount']);
        $this->assertSame('84.00', $q['total']);
    }

    public function test_entered_coupon_takes_priority_without_stacking(): void
    {
        $this->happy(['discount_percent' => '20']);
        $p = $this->coupon();
        $q = app(PricingService::class)->quote($this->payload($this->product(), ['coupon_code' => $p->code]));
        $this->assertSame('10.00', $q['discount_amount']);
    }

    public function test_happy_hour_start_is_inclusive_and_end_is_exclusive(): void
    {
        $p = $this->happy(['starts_at' => now(), 'ends_at' => now()->addHour()]);
        $this->assertTrue($p->isActive());
        $this->travel(60)->minutes();
        $this->assertFalse($p->isActive());
        $q = app(PricingService::class)->quote($this->payload($this->product()));
        $this->assertNull($q['promotion']);
    }

    public function test_invalid_expired_disabled_exhausted_and_below_minimum_coupons_fail(): void
    {
        $item = $this->product();
        $p = $this->coupon();
        $this->actingAs($this->staff());
        foreach ([['code' => 'UNKNOWN'], ['ends_at' => now()->subMinute()], ['is_enabled' => false], ['times_used' => 10], ['minimum_spend' => '200']] as $change) {
            $p->forceFill(array_merge(['code' => 'SAVE10', 'ends_at' => now()->addHour(), 'is_enabled' => true, 'times_used' => 0, 'minimum_spend' => '0'], array_diff_key($change, ['code' => true])))->save();
            $this->postJson('/orders/quote', $this->payload($item, ['coupon_code' => $change['code'] ?? 'SAVE10']))->assertUnprocessable()->assertJsonValidationErrors('coupon_code');
        }
    }

    public function test_coupon_limit_is_rechecked_when_order_is_submitted(): void
    {
        $p = $this->coupon(['usage_limit' => 1]);
        $item = $this->product();
        $data = $this->payload($item, ['coupon_code' => $p->code]);
        app(PricingService::class)->quote($data);
        app(OrderService::class)->create($this->payload($item, ['coupon_code' => $p->code]), $this->staff());
        $this->actingAs($this->staff())->postJson('/counter/orders', $data)->assertUnprocessable();
        $this->assertSame(1, $p->fresh()->times_used);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_customer_can_schedule_and_view_only_own_order(): void
    {
        $user = $this->staff('customer');
        $item = $this->product();
        $data = $this->payload($item, ['order_type' => 'pickup', 'pickup_at' => now()->addHour()->format('Y-m-d\TH:i')]);
        $this->actingAs($user)->post('/preorders', $data)->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->assertSame($user->id, $order->customer_id);
        $this->get('/my/orders/'.$order->id)->assertOk();
        $this->get('/my/orders')->assertSee($order->number);
        $this->get('/preorders/create')->assertOk();
        $this->actingAs($this->staff('customer'))->get('/my/orders/'.$order->id)->assertNotFound();
    }

    public function test_pickup_time_limits_and_impersonation_are_enforced(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff('customer'));
        foreach ([now()->subHour(), now()->addMinutes(5), now()->addDays(8)] as $time) {
            $this->postJson('/preorders', $this->payload($item, ['order_type' => 'pickup', 'pickup_at' => $time->format('Y-m-d\TH:i')]))->assertUnprocessable();
        }
        $this->postJson('/preorders', $this->payload($item, ['order_type' => 'pickup', 'pickup_at' => now()->addHour()->format('Y-m-d\TH:i'), 'customer_id' => 999]))->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_owner_can_cancel_only_pending_unpaid_pickup(): void
    {
        $user = $this->staff('customer');
        $item = $this->product();
        $o = app(OrderService::class)->create($this->payload($item, ['order_type' => 'pickup', 'pickup_at' => now()->addHour()->format('Y-m-d\TH:i')]), $user);
        $this->actingAs($this->staff('customer'))->patch('/my/orders/'.$o->id.'/cancel')->assertForbidden();
        $this->actingAs($user)->patch('/my/orders/'.$o->id.'/cancel')->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $o->fresh()->status);
    }

    public function test_customer_cancellation_rechecks_locked_state_after_staff_starts_preparation(): void
    {
        $customer = $this->staff('customer');
        $order = app(OrderService::class)->create($this->payload($this->product(), ['order_type' => 'pickup', 'pickup_at' => now()->addHour()->format('Y-m-d\TH:i')]), $customer);
        $stale = Order::findOrFail($order->id);
        $order->updateStatus('preparing');
        try {
            $stale->updateStatus('cancelled', $customer);
            $this->fail('A stale pending model must not bypass the cancellation rule.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertSame('preparing', $order->fresh()->status);
    }

    public function test_admin_creates_promotion_with_normalized_code(): void
    {
        $this->actingAs($this->staff('admin'))->post('/admin/promotions', ['kind' => 'coupon', 'name' => 'Welcome', 'discount_percent' => '12.50', 'minimum_spend' => '300.00', 'code' => 'welcome12', 'usage_limit' => 50, 'starts_at' => now()->format('Y-m-d\TH:i'), 'ends_at' => now()->addDay()->format('Y-m-d\TH:i'), 'is_enabled' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('promotions', ['code' => 'WELCOME12', 'kind' => 'coupon']);
    }

    public function test_invalid_promotion_dates_percent_and_limit_are_rejected(): void
    {
        $this->actingAs($this->staff('admin'))->post('/admin/promotions', ['kind' => 'happy_hour', 'name' => 'Bad', 'discount_percent' => '101', 'minimum_spend' => 0, 'starts_at' => now()->format('Y-m-d\TH:i'), 'ends_at' => now()->subHour()->format('Y-m-d\TH:i'), 'is_enabled' => 1])->assertSessionHasErrors(['discount_percent', 'ends_at']);
    }
}
