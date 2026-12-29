<?php

namespace App\Models;

use App\Services\OrderService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUSES = ['pending', 'preparing', 'ready', 'completed', 'cancelled'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['stock_plan' => 'array', 'stamp_earned' => 'boolean', 'pickup_at' => 'datetime', 'paid_at' => 'datetime', 'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'vat_amount' => 'decimal:2', 'total' => 'decimal:2', 'tendered_amount' => 'decimal:2', 'change_amount' => 'decimal:2', 'discount_percent' => 'decimal:2'];
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function promotion()
    {
        return $this->belongsTo(Promotion::class);
    }

    public function calculateTotal(): string
    {
        return Money::decimal($this->items->sum(fn ($line) => Money::minor($line->line_total)));
    }

    public function confirmOrder(array $data, User $actor): self
    {
        return app(OrderService::class)->create($data, $actor);
    }

    public function updateStatus(string $status, ?User $actor = null): self
    {
        return app(OrderService::class)->status($this, $status, $actor);
    }

    public function schedulePickup(string $at): void
    {
        app(OrderService::class)->checkPickup($at);
        $this->pickup_at = $at;
    }

    public function recordPayment(string $method, ?string $amount = null): self
    {
        return app(OrderService::class)->pay($this, $method, $amount);
    }

    public function receipt()
    {
        return $this->hasOne(Receipt::class);
    }

    public function feedback()
    {
        return $this->hasOne(Feedback::class);
    }

    public function dailyClosing()
    {
        return $this->belongsTo(DailyClosing::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function canRedeem(): bool
    {
        return $this->customer_id && ! $this->promotion_id && ! $this->reward && $this->status === 'pending' && $this->payment_status === 'unpaid';
    }
}
