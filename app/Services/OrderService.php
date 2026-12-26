<?php

namespace App\Services;

use App\Models\DailyClosing;
use App\Models\LoyaltyCard;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\Receipt;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private PricingService $pricing, private InventoryService $inventory) {}

    public function checkPickup(string $at): void
    {
        $time = CarbonImmutable::parse($at, config('app.timezone'));
        if ($time->lt(now()->addMinutes(config('cafe.pickup_min_minutes'))) || $time->gt(now()->addDays(config('cafe.pickup_max_days')))) {
            $this->invalid('pickup_at', 'Choose pickup at least 15 minutes and at most 7 days from now.');
        }
    }

    public function create(array $data, User $actor): Order
    {
        $existing = Order::where('submission_key', $data['submission_key'])->first();
        if ($existing) {
            abort_unless($existing->created_by === $actor->id, 403);

            return $existing;
        }

        try {
            return DB::transaction(function () use ($data, $actor) {
                $customer = $this->customer($data, $actor);
                if ($data['order_type'] === 'pickup') {
                    $this->checkPickup($data['pickup_at']);
                }
                if ($actor->role === 'customer' && $data['order_type'] !== 'pickup') {
                    $this->invalid('order_type', 'Customer orders must have a scheduled pickup.');
                }
                $quote = $this->pricing->quote($data, true);
                $this->reserve($quote);
                $order = Order::create(['submission_key' => $data['submission_key'], 'tracking_token' => Str::random(48), 'customer_id' => $customer?->id, 'created_by' => $actor->id, 'customer_name' => $data['customer_name'] ?? $customer?->name, 'customer_phone' => $data['customer_phone'] ?? $customer?->phone, 'order_type' => $data['order_type'], 'pickup_at' => $data['order_type'] === 'pickup' ? $data['pickup_at'] : null]);
                $order->number = 'CC-'.now()->format('ymd').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
                $this->writeQuote($order, $quote);

                return $order->fresh('items.addOns');
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            $existing = Order::where('submission_key', $data['submission_key'])->first();
            if (! $existing) {
                throw $e;
            }abort_unless($existing->created_by === $actor->id, 403);

            return $existing;
        }
    }

    public function edit(Order $given, array $data, User $actor): Order
    {
        return DB::transaction(function () use ($given, $data, $actor) {
            $order = Order::lockForUpdate()->findOrFail($given->id);
            if ($order->status !== 'pending' || $order->payment_status !== 'unpaid') {
                $this->invalid('order', 'Only pending, unpaid orders can be edited.');
            }
            $customer = $this->customer($data, $actor);
            if ($data['order_type'] === 'pickup') {
                $this->checkPickup($data['pickup_at']);
            }
            LoyaltyCard::release($order);
            $order->reward = null;
            $this->releaseCoupon($order);
            $quote = $this->pricing->quote($data, true);
            $this->reserve($quote);
            $order->fill(['customer_id' => $customer?->id, 'customer_name' => $data['customer_name'] ?? $customer?->name, 'customer_phone' => $data['customer_phone'] ?? $customer?->phone, 'order_type' => $data['order_type'], 'pickup_at' => $data['order_type'] === 'pickup' ? $data['pickup_at'] : null]);
            $order->items()->delete();
            $this->writeQuote($order, $quote);

            return $order->fresh('items.addOns');
        }, 3);
    }

    public function status(Order $given, string $status, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($given, $status, $actor) {
            $order = Order::lockForUpdate()->findOrFail($given->id);
            if ($actor?->role === 'customer') {
                abort_unless($status === 'cancelled' && $order->customer_id === $actor->id && $order->status === 'pending' && $order->payment_status === 'unpaid', 403);
            }
            $allowed = ['pending' => ['preparing', 'cancelled'], 'preparing' => ['ready', 'cancelled'], 'ready' => ['completed', 'cancelled'], 'completed' => [], 'cancelled' => []];
            if (! in_array($status, $allowed[$order->status] ?? [], true)) {
                $this->invalid('status', 'That status transition is not allowed.');
            }
            if ($status === 'completed' && $order->payment_status !== 'paid') {
                $this->invalid('status', 'Record payment before completing an order.');
            }
            if ($status === 'cancelled') {
                if ($order->payment_status === 'paid') {
                    $this->invalid('status', 'Paid orders cannot be cancelled; refund handling is outside this version.');
                }
                LoyaltyCard::release($order);
                $this->releaseCoupon($order);
            }
            if ($status === 'completed') {
                $this->inventory->fulfill($order, $actor);
                LoyaltyCard::addStamp($order);
            }
            $order->status = $status;
            $order->save();

            return $order;
        }, 3);
    }

    public function pay(Order $given, string $method, ?string $tendered): Order
    {
        return DB::transaction(function () use ($given, $method, $tendered) {
            $order = Order::lockForUpdate()->findOrFail($given->id);
            if ($order->status === 'cancelled' || $order->payment_status === 'paid') {
                $this->invalid('payment', 'This order is cancelled or already paid.');
            }
            if (! in_array($method, ['cash', 'card', 'mobile'], true)) {
                $this->invalid('payment_method', 'Choose a valid payment method.');
            }
            $total = Money::minor($order->total);
            $amount = $method === 'cash' ? Money::minor($tendered ?? '0') : $total;
            if ($amount < $total) {
                $this->invalid('tendered_amount', 'Cash received must cover the order total.');
            }
            $paidAt = now();
            DailyClosing::ensureOpen($paidAt->toDateString());
            $order->fill(['payment_status' => 'paid', 'payment_method' => $method, 'paid_at' => $paidAt, 'tendered_amount' => Money::decimal($amount), 'change_amount' => Money::decimal($amount - $total)])->save();
            Receipt::generate($order);

            return $order;
        }, 3);
    }

    private function customer(array $data, User $actor): ?User
    {
        if ($actor->role === 'customer') {
            return $actor;
        }
        if (empty($data['customer_id'])) {
            return null;
        }

        return User::where('role', 'customer')->findOrFail($data['customer_id']);
    }

    private function reserve(array $quote): void
    {
        if (($quote['promotion']['kind'] ?? null) === 'coupon') {
            Promotion::whereKey($quote['promotion']['id'])->increment('times_used');
        }
    }

    private function releaseCoupon(Order $order): void
    {
        if ($order->coupon_code && $order->promotion_id) {
            $p = Promotion::lockForUpdate()->find($order->promotion_id);
            if ($p && $p->times_used > 0) {
                $p->decrement('times_used');
            }
        }
    }

    private function writeQuote(Order $order, array $quote): void
    {
        $order->fill(collect($quote)->only(['subtotal', 'discount_amount', 'vat_amount', 'total'])->all());
        $order->fill(['promotion_id' => $quote['promotion']['id'] ?? null, 'promotion_name' => $quote['promotion']['name'] ?? null, 'coupon_code' => $quote['promotion']['code'] ?? null, 'discount_percent' => $quote['promotion']['percent'] ?? '0.00'])->save();

        foreach ($quote['lines'] as $line) {
            $addons = $line['addons'];
            unset($line['addons']);
            $row = $order->items()->create($line);
            $row->addOns()->createMany($addons);
        }
        $order->update(['stock_plan' => $this->inventory->plan($order)]);
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
