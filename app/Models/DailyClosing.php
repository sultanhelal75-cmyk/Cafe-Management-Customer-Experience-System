<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DailyClosing extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['opening_cash' => 'decimal:2', 'cash_sales' => 'decimal:2', 'counted_cash' => 'decimal:2', 'expected_cash' => 'decimal:2', 'difference' => 'decimal:2'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // The single cafe row serializes payments and closing even for an empty till.
    public static function ensureOpen(string $date): void
    {
        DigitalMenu::lockForUpdate()->findOrFail(1);
        if (self::where('date', $date)->lockForUpdate()->first()) {
            throw ValidationException::withMessages(['date' => 'This business day is already closed.']);
        }
    }

    public static function calculateExpectedCash(string $opening, int $cash): int
    {
        return Money::minor($opening) + $cash;
    }

    public static function reconcileCash(array $data, User $actor): self
    {
        return DB::transaction(function () use ($data, $actor) {
            $date = $data['date'];
            DigitalMenu::current();
            self::ensureOpen($date);
            $paid = Order::where('payment_status', 'paid')->whereBetween('paid_at', [$date.' 00:00:00', $date.' 23:59:59']);
            $orders = (clone $paid)->lockForUpdate()->get(['id', 'total', 'payment_method', 'status']);
            if ($orders->contains(fn ($o) => $o->status !== 'completed')) {
                throw ValidationException::withMessages(['date' => 'Finish all paid orders for this day before closing.']);
            }
            $cash = $orders->where('payment_method', 'cash')->sum(fn ($o) => Money::minor($o->total));
            $expected = self::calculateExpectedCash($data['opening_cash'], $cash);
            $difference = Money::minor($data['counted_cash']) - $expected;
            $closing = self::create($data + ['user_id' => $actor->id, 'cash_sales' => Money::decimal($cash),
                'expected_cash' => Money::decimal($expected), 'difference' => ($difference < 0 ? '-' : '').Money::decimal(abs($difference))]);
            $paid->update(['daily_closing_id' => $closing->id]);

            return $closing;
        }, 3);
    }
}
