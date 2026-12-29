<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoyaltyCard extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fifth_reward_used' => 'boolean', 'tenth_reward_used' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public const REWARDS = [5 => 'Brownie with ice cream', 10 => 'Regular drink'];

    // Called inside the completion transaction, after locking the order.
    public static function addStamp(Order $order): void
    {
        if (! $order->customer_id || $order->stamp_earned || Money::minor($order->total) < 30000) {
            return;
        }
        User::lockForUpdate()->findOrFail($order->customer_id);
        $card = self::where('user_id', $order->customer_id)->lockForUpdate()->first()
            ?? new self(['user_id' => $order->customer_id, 'stamps' => 0]);
        if ($card->stamps === 10 && $card->fifth_reward_used && $card->tenth_reward_used) {
            // Do not reset a card while a reward can still be returned by cancelling.
            if (Order::where('customer_id', $order->customer_id)->whereNotNull('reward')
                ->where('payment_status', 'unpaid')->where('status', '!=', 'cancelled')->lockForUpdate()->first()) {
                return;
            }
            $card->fill(['stamps' => 0, 'fifth_reward_used' => false, 'tenth_reward_used' => false]);
        }
        if ($card->stamps < 10) {
            $card->stamps++;
            $card->save();
            $order->stamp_earned = true;
        }
    }

    public function available(int $milestone): bool
    {
        return $this->stamps >= $milestone && match ($milestone) {
            5 => ! $this->fifth_reward_used, 10 => ! $this->tenth_reward_used, default => false,
        };
    }

    public static function redeemReward(Order $given, User $actor, int $lineId): void
    {
        DB::transaction(function () use ($given, $actor, $lineId) {
            $order = Order::lockForUpdate()->findOrFail($given->id);
            abort_if($actor->role === 'customer' && $actor->id !== $order->customer_id, 404);
            if (! $order->canRedeem()) {
                throw ValidationException::withMessages(['reward' => 'Use a pending, unpaid customer order without another offer.']);
            }
            $line = $order->items()->findOrFail($lineId);
            $reward = $line->rewardType();
            $card = self::where('user_id', $order->customer_id)->lockForUpdate()->first();
            if (! $reward || ! $card?->available($reward)) {
                throw ValidationException::withMessages(['reward' => 'This reward is unavailable for the selected item.']);
            }
            $card->update([self::usedField($reward) => true]);
            // One base unit is free. Extra servings and customizations stay taxable.
            $discount = Money::minor($line->unit_price);
            $taxable = Money::minor($line->subtotal) - $discount;
            $vat = Money::percent($taxable, $line->vat_rate);
            $orderVat = Money::minor($order->vat_amount) - Money::minor($line->vat_amount) + $vat;
            $line->update(['discount_amount' => Money::decimal($discount), 'vat_amount' => Money::decimal($vat),
                'line_total' => Money::decimal($taxable + $vat)]);
            $order->update(['reward' => $reward, 'discount_amount' => Money::decimal($discount),
                'vat_amount' => Money::decimal($orderVat), 'total' => Money::decimal(Money::minor($order->subtotal) - $discount + $orderVat)]);
        }, 3);
    }

    private static function usedField(int $reward): string
    {
        return $reward === 5 ? 'fifth_reward_used' : 'tenth_reward_used';
    }

    public static function release(Order $order): void
    {
        if ($order->reward) {
            self::where('user_id', $order->customer_id)->update([self::usedField($order->reward) => false]);
        }
    }
}
