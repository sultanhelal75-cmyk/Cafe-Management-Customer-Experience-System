<?php

namespace Tests\Feature;

use App\Models\DailyClosing;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\SalesReport;
use App\Services\OrderService;
use Tests\CafeTestCase;

class ReportingTest extends CafeTestCase
{
    private function sale(MenuItem $item, string $method = 'cash', int $qty = 1, array $options = []): Order
    {
        $data = $this->payload($item, $options + ['items' => [['menu_item_id' => $item->id, 'quantity' => $qty]]]);
        $order = app(OrderService::class)->create($data, $this->staff());
        $order->recordPayment($method, '1000.00');
        $order->updateStatus('preparing');
        $order->updateStatus('ready');

        return $order->updateStatus('completed');
    }

    private function drawer(): array
    {
        return ['date' => '2026-12-10', 'opening_cash' => '500', 'counted_cash' => '600.25', 'confirm' => 1];
    }

    public function test_reporting_uses_paid_completed_orders_and_saved_prices_and_categories(): void
    {
        $this->coupon();
        $item = $this->product(['name' => 'Latte']);
        $this->sale($item, 'cash', 2, ['coupon_code' => 'SAVE10']);
        $this->sale($this->product(['name' => 'Brownie', 'category' => 'Desserts']), 'card');
        $item->update(['category' => 'Cold Drinks', 'price' => '800', 'name' => 'Iced latte']);
        $pending = app(OrderService::class)->create($this->payload($item), $this->staff());
        $pending->recordPayment('mobile');
        $this->travel(1)->day();
        $this->sale($item, 'mobile');
        $report = new SalesReport('2026-12-10', '2026-12-10');
        $this->assertSame(['Orders' => 2, 'Before discounts' => '300.00', 'Discounts' => '20.00', 'Net revenue' => '280.00', 'VAT' => '14.00', 'Collected' => '294.00'], $report->calculateRevenue());
        $this->assertSame('Latte', $report->rankProducts()->first()->label);
        $this->assertSame('Hot Drinks', $report->rankCategories()->first()->label);
        $this->assertCount(2, $report->byMethod());
        $this->actingAs($this->staff('admin'))->get('/reports?from=2026-12-10&to=2026-12-10')->assertOk()->assertSee('294.00')->assertSee('Latte')->assertDontSee('Iced latte');
        $this->get('/reports?from=2026-12-11&to=2026-12-10')->assertSessionHasErrors('to');
        $this->get('/reports?from=2026-11-01&to=2026-11-30')->assertOk()->assertSee('No paid, completed orders');
    }

    public function test_drawer_counts_cash_net_of_change_and_links_all_paid_orders(): void
    {
        $item = $this->product();
        $this->sale($item);
        $this->sale($item, 'card');
        $this->sale($item, 'mobile');
        $staff = $this->staff();
        $this->actingAs($staff)->post('/closings', $this->drawer())->assertSessionHasNoErrors();
        $day = DailyClosing::firstOrFail();
        $this->assertSame($staff->id, $day->user_id);
        $this->assertSame('105.00', $day->cash_sales);
        $this->assertSame('605.00', $day->expected_cash);
        $this->assertSame('-4.75', $day->difference);
        $this->assertCount(3, $day->orders);
        $this->get('/closings')->assertOk()->assertSee('-4.75');
        $this->post('/closings', $this->drawer())->assertSessionHasErrors('date');
        $order = app(OrderService::class)->create($this->payload($item), $staff);
        $this->post(route('counter.orders.payment', $order), ['payment_method' => 'mobile'])->assertSessionHasErrors('date');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->travel(1)->day();
        $order->recordPayment('mobile');
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_day_cannot_close_with_unfinished_paid_orders_or_future_date(): void
    {
        $staff = $this->staff();
        $order = app(OrderService::class)->create($this->payload($this->product()), $staff);
        $order->recordPayment('cash', '110');
        $this->actingAs($staff)->post('/closings', $this->drawer())->assertSessionHasErrors('date');
        $this->post('/closings', ['date' => '2026-12-11'] + $this->drawer())->assertSessionHasErrors('date');
        $this->post('/closings', ['confirm' => 0] + $this->drawer())->assertSessionHasErrors('confirm');
        $this->assertDatabaseCount('daily_closings', 0);
    }

    public function test_reports_are_admin_only_and_customers_cannot_close_the_drawer(): void
    {
        $this->actingAs($this->staff('customer'))->post('/closings', $this->drawer())->assertForbidden();
        $this->get('/reports')->assertForbidden();
        $this->actingAs($this->staff())->get('/reports')->assertForbidden();
        $this->get('/loyalty')->assertForbidden();
        $this->get('/closings')->assertOk();
    }
}
