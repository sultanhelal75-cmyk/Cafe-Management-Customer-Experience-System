<?php

namespace Tests\Feature;

use App\Models\LoyaltyCard;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Tests\CafeTestCase;

class CustomerCareTest extends CafeTestCase
{
    private function orderFor(User $user, MenuItem $item, array $options = []): Order
    {
        return app(OrderService::class)->create($this->payload($item, $options + ['customer_id' => $user->id]), $this->staff());
    }

    private function finish(Order $order): Order
    {
        $order->recordPayment('card');
        $order->updateStatus('preparing');
        $order->updateStatus('ready');

        return $order->updateStatus('completed');
    }

    public function test_threshold_is_inclusive_and_requires_payment_and_completion(): void
    {
        $user = $this->staff('customer');
        $low = $this->product(['price' => '299.99', 'vat_rate' => 0]);
        $this->finish($this->orderFor($user, $low));
        $this->assertDatabaseCount('loyalty_cards', 0);
        $item = $this->product(['price' => '300', 'vat_rate' => 0]);
        $order = $this->orderFor($user, $item);
        $order->recordPayment('cash', '400');
        $this->assertDatabaseCount('loyalty_cards', 0);
        $order->updateStatus('preparing');
        $order->updateStatus('ready');
        $order->updateStatus('completed');
        $this->actingAs($this->staff())->patch(route('counter.orders.status', $order), ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->assertSame(1, $user->loyaltyCard->stamps);
        $this->actingAs($user)->get('/loyalty')->assertOk()->assertSee('1 of 10 stamps')->assertSee($order->number);
    }

    public function test_brownie_reward_is_reserved_once_and_released_on_cancellation_or_edit(): void
    {
        $user = $this->staff('customer');
        $card = LoyaltyCard::create(['user_id' => $user->id, 'stamps' => 5]);
        $brownie = $this->product(['name' => 'Chocolate Brownie', 'category' => 'Desserts']);
        $one = $this->orderFor($user, $brownie);
        $two = $this->orderFor($user, $brownie);
        $this->actingAs($user)->get(route('orders.show', $one))->assertOk()->assertSee('Redeem 5');
        $this->post(route('reward', $one), ['line_id' => $one->items->first()->id])->assertSessionHasNoErrors();
        $this->assertSame('0.00', $one->fresh()->total);
        $this->get(route('orders.show', $one))->assertSee('Brownie with ice cream');
        $this->post(route('reward', $two), ['line_id' => $two->items->first()->id])->assertSessionHasErrors('reward');
        $one->updateStatus('cancelled', $user);
        $this->assertFalse($card->fresh()->fifth_reward_used);
        $this->post(route('reward', $two), ['line_id' => $two->items->first()->id])->assertSessionHasNoErrors();
        app(OrderService::class)->edit($two, $this->payload($brownie), $this->staff());
        $this->assertFalse($card->fresh()->fifth_reward_used);
        $this->assertSame('105.00', $two->fresh()->total);
    }

    public function test_drink_reward_only_covers_one_base_price_and_keeps_addons_taxable(): void
    {
        $user = $this->staff('customer');
        $card = LoyaltyCard::create(['user_id' => $user->id, 'stamps' => 10, 'fifth_reward_used' => true]);
        $item = $this->product();
        $shot = $this->extra();
        $item->addOns()->attach($shot);
        $order = $this->orderFor($user, $item, ['items' => [['menu_item_id' => $item->id, 'quantity' => 2,
            'addons' => [['add_on_id' => $shot->id, 'quantity' => 1]]]]]);
        $data = ['line_id' => $order->items->first()->id];
        $this->actingAs($this->staff('customer'))->post(route('reward', $order), $data)->assertNotFound();
        $this->actingAs($user)->post(route('reward', $order), $data)->assertSessionHasNoErrors();
        $this->assertSame('147.00', $order->fresh()->total);
        $this->assertSame('147.00', $order->fresh()->calculateTotal());
        $this->finish($order);
        $this->assertTrue($card->fresh()->tenth_reward_used);
        $this->finish($this->orderFor($user, $this->product(['price' => '350'])));
        $this->assertSame(1, $card->fresh()->stamps);
    }

    public function test_reward_cannot_stack_with_coupon_or_happy_hour(): void
    {
        $user = $this->staff('customer');
        LoyaltyCard::create(['user_id' => $user->id, 'stamps' => 10]);
        $this->coupon();
        $this->happy();

        foreach ([['coupon_code' => 'SAVE10'], []] as $data) {
            $order = $this->orderFor($user, $this->product(), $data);
            $this->actingAs($user)->post(route('reward', $order), ['line_id' => $order->items->first()->id])->assertSessionHasErrors('reward');
        }
        $this->assertFalse($user->loyaltyCard->tenth_reward_used);
    }

    public function test_paid_receipt_is_private_printable_and_uses_original_charges(): void
    {
        $user = $this->staff('customer');
        $item = $this->product();
        $order = $this->orderFor($user, $item);
        $url = route('receipt', $order);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($user)->get($url)->assertNotFound();
        $order->recordPayment('cash', '200');
        $item->updatePrice('900.00', '10.00');
        $this->get($url)->assertOk()->assertSee('R-'.$order->number)->assertSee('105.00')->assertSee('95.00')
            ->assertSee('Print or save as PDF')->assertDontSee('900.00');
        $this->get(route('receipt.walkin', $order->tracking_token))->assertNotFound();
        $this->actingAs($this->staff('customer'))->get($url)->assertNotFound();
        $this->actingAs($this->staff())->get($url)->assertOk();
        $this->post(route('counter.orders.payment', $order), ['payment_method' => 'card'])->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('receipts', 1);
    }

    public function test_walk_in_receipt_requires_private_tracking_token_and_payment(): void
    {
        $order = app(OrderService::class)->create($this->payload($this->product(), ['customer_phone' => '01711111111']), $this->staff());
        $url = route('receipt.walkin', $order->tracking_token);
        $this->get($url)->assertNotFound();
        $order->recordPayment('mobile');
        $this->get($url)->assertOk()->assertSee('Mobile payment')->assertDontSee('01711111111');
        $this->get(route('receipt.walkin', str_repeat('Z', 48)))->assertNotFound();
    }

    public function test_only_owner_can_review_once_after_completion_and_staff_can_read_it(): void
    {
        $user = $this->staff('customer');
        $order = $this->orderFor($user, $this->product());
        $url = route('feedback.submit', $order);
        $this->actingAs($user)->post($url, ['rating' => 4])->assertSessionHasErrors('rating');
        $this->finish($order);
        $this->actingAs($this->staff('customer'))->post($url, ['rating' => 3])->assertNotFound();
        $this->actingAs($user)->post($url, ['rating' => 6])->assertSessionHasErrors('rating');
        $this->get(route('orders.show', $order))->assertSee('Submit feedback');
        $this->post($url, ['rating' => 5, 'comment' => '<b>Excellent</b>'])->assertSessionHasNoErrors();
        $this->post($url, ['rating' => 1])->assertSessionHasErrors('rating');
        $this->get(route('orders.show', $order))->assertSee('Your rating')->assertDontSee('Submit feedback');
        $this->get('/feedback')->assertForbidden();
        $this->actingAs($this->staff())->get('/feedback')->assertOk()->assertSee('&lt;b&gt;Excellent&lt;/b&gt;', false);
        $this->assertDatabaseCount('feedback', 1);
    }
}
