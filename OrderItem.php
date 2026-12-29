<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['combo_contents' => 'array', 'unit_price' => 'decimal:2', 'vat_rate' => 'decimal:2', 'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'vat_amount' => 'decimal:2', 'line_total' => 'decimal:2'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function addOns()
    {
        return $this->hasMany(OrderAddOn::class);
    }

    public function calculateLineTotal(): string
    {
        return $this->line_total;
    }

    public function rewardType(): ?int
    {
        if ($this->combo_contents || $this->unit_price <= 0) {
            return null;
        }
        if ($this->category === 'Desserts' && str_contains(strtolower($this->name), 'brownie')) {
            return 5;
        }

        return in_array($this->category, ['Hot Drinks', 'Cold Drinks'], true) ? 10 : null;
    }
}
