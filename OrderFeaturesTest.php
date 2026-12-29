<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderService;
use Tests\CafeTestCase;

class OrderFeaturesTest extends CafeTestCase
{
    public function test_staff_creates_walkin_order_with_private_tracking_token(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff())->post('/counter/orders', $this->payload($item))->assertSessionHasNoErrors()->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertNull($order->customer_id);
        $this->assertSame('105.00', $order->total);
        $this->assertCount(1, $order->items);
        $this->assertSame(48, strlen($order->tracking_token));
        $this->get('/counter/orders/'.$order->id)->assertOk()->assertSee($order->number);
    }

    public function test_repeated_submission_creates_one_order_and_uses_coupon_once(): void
    {
        $coupon = $this->coupon();
        $item = $this->product();
        $data = $this->payload($item, ['coupon_code' => $coupon->code]);
        $this->actingAs($this->staff());
        $this->post('/counter/orders', $data)->assertRedirect();
        $this->post('/counter/orders', $data)->assertRedirect();
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(1, $coupon->fresh()->times_used);
    }

    public function test_another_actor_cannot_reuse_an_existing_submission_key(): void
    {
        $item = $this->product();
        $data = $this->payload($item);
        $this->actingAs($this->staff())->post('/counter/orders', $data)->assertRedirect();
        $this->actingAs($this->staff())->post('/counter/orders', $data)->assertForbidden();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_status_progress_payment_and_completion(): void
    {
        $order = app(OrderService::class)->create($this->payload($this->product()), $this->staff());
        $this->actingAs($this->staff());
        $this->patchJson('/counter/orders/'.$order->id.'/status', ['status' => 'completed'])->assertUnprocessable();
        foreach (['preparing', 'ready'] as $s) {
            $this->patch('/counter/orders/'.$order->id.'/status', ['status' => $s])->assertSessionHasNoErrors();
        }
        $this->patchJson('/counter/orders/'.$order->id.'/status', ['status' => 'completed'])->assertUnprocessable();
        $this->post('/counter/orders/'.$order->id.'/payment', ['payment_method' => 'cash', 'tendered_amount' => '200'])->assertSessionHasNoErrors();
        $this->assertSame('95.00', $order->fresh()->change_amount);
        $this->patch('/counter/orders/'.$order->id.'/status', ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('completed', $order->fresh()->status);
        $this->patchJson('/counter/orders/'.$order->id.'/status', ['status' => 'preparing'])->assertUnprocessable();
    }

    public function test_insufficient_cash_and_duplicate_payment_are_rejected(): void
    {
        $o = app(OrderService::class)->create($this->payload($this->product()), $this->staff());
        $this->actingAs($this->staff());
        $this->postJson('/counter/orders/'.$o->id.'/payment', ['payment_method' => 'cash', 'tendered_amount' => '1'])->assertUnprocessable();
        $this->assertSame('unpaid', $o->fresh()->payment_status);
        $this->post('/counter/orders/'.$o->id.'/payment', ['payment_method' => 'card'])->assertSessionHasNoErrors();
        $this->postJson('/counter/orders/'.$o->id.'/payment', ['payment_method' => 'card'])->assertUnprocessable();
        $this->patchJson('/counter/orders/'.$o->id.'/status', ['status' => 'cancelled'])->assertUnprocessable();
    }

    public function test_unpaid_cancellation_releases_coupon_exactly_once(): void
    {
        $p = $this->coupon();
        $o = app(OrderService::class)->create($this->payload($this->product(), ['coupon_code' => $p->code]), $this->staff());
        $this->assertSame(1, $p->fresh()->times_used);
        $this->actingAs($this->staff());
        $this->patch('/counter/orders/'.$o->id.'/status', ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame(0, $p->fresh()->times_used);
        $this->patchJson('/counter/orders/'.$o->id.'/status', ['status' => 'cancelled'])->assertUnprocessable();
        $this->assertSame(0, $p->fresh()->times_used);
    }

    public function test_pending_order_edit_recalculates_current_prices_and_replaces_lines(): void
    {
        $item = $this->product();
        $o = app(OrderService::class)->create($this->payload($item), $this->staff());
        $item->updatePrice('200.00', '5.00');
        $this->actingAs($this->staff())->patch('/counter/orders/'.$o->id, $this->payload($item, ['items' => [['menu_item_id' => $item->id, 'quantity' => 2]]]))->assertSessionHasNoErrors();
        $this->assertSame('420.00', $o->fresh()->total);
        $this->assertDatabaseCount('order_items', 1);
    }

    public function test_edit_failure_rolls_back_coupon_and_original_order(): void
    {
        $p = $this->coupon(['usage_limit' => 1]);
        $item = $this->product();
        $o = app(OrderService::class)->create($this->payload($item, ['coupon_code' => $p->code]), $this->staff());
        $item->setAvailability(false);
        $this->actingAs($this->staff())->patchJson('/counter/orders/'.$o->id, $this->payload($item, ['coupon_code' => $p->code]))->assertUnprocessable();
        $this->assertSame(1, $p->fresh()->times_used);
        $this->assertSame('94.50', $o->fresh()->total);
        $this->assertDatabaseCount('order_items', 1);
    }

    public function test_preparing_order_cannot_be_edited(): void
    {
        $item = $this->product();
        $o = app(OrderService::class)->create($this->payload($item), $this->staff());
        $o->updateStatus('preparing');
        $this->actingAs($this->staff())->patchJson('/counter/orders/'.$o->id, $this->payload($item))->assertUnprocessable();
    }

    public function test_tracking_does_not_expose_customer_contact_or_internal_ids(): void
    {
        $o = app(OrderService::class)->create($this->payload($this->product(), ['customer_name' => 'Private Person', 'customer_phone' => '01712345678']), $this->staff());
        $this->get('/track/'.$o->tracking_token)->assertOk()->assertDontSee('Private Person')->assertDontSee('01712345678');
        $r = $this->getJson('/track/'.$o->tracking_token.'/live')->assertOk()->assertJsonPath('status', 'pending');
        $this->assertArrayNotHasKey('customer_id', $r->json());
        $this->get('/track/'.str_repeat('x', 48))->assertNotFound();
    }

    public function test_new_staff_pages_render(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff());
        foreach (['/counter/orders', '/counter/orders/create', '/counter/availability'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_new_admin_pages_render(): void
    {
        $item = $this->product();
        $p = $this->coupon();
        $this->actingAs($this->staff('admin'));
        foreach (['/admin/menu', '/admin/menu/create', '/admin/menu/create?kind=combo', '/admin/menu/'.$item->id.'/edit', '/admin/menu/settings', '/admin/addons', '/admin/promotions', '/admin/promotions/create?kind=happy_hour', '/admin/promotions/'.$p->id.'/edit'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
