<?php

namespace App\Models;

use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $fillable = ['kind', 'name', 'discount_percent', 'starts_at', 'ends_at', 'minimum_spend', 'is_enabled', 'code', 'usage_limit'];

    protected function casts(): array
    {
        return ['discount_percent' => 'decimal:2', 'minimum_spend' => 'decimal:2', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_enabled' => 'boolean'];
    }

    public function isActive(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return $this->is_enabled && $at->gte($this->starts_at) && $at->lt($this->ends_at);
    }

    public function calculateDiscount(int $subtotal): int
    {
        return Money::percent($subtotal, $this->discount_percent);
    }
}
