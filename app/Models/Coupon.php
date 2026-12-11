<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;

class Coupon extends Promotion
{
    protected $table = 'promotions';

    protected static function booted(): void
    {
        static::addGlobalScope('coupon', fn (Builder $q) => $q->where('kind', 'coupon'));
        static::creating(function ($p) {
            $p->kind = 'coupon';
        });
    }

    public function validate(int $subtotal): bool
    {
        return $this->isActive() && $subtotal >= Money::minor($this->minimum_spend) && $this->times_used < $this->usage_limit;
    }
}
