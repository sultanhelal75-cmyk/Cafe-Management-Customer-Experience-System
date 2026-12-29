<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

class OrderAddOn extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2'];
    }

    public function calculateCost(): string
    {
        return Money::decimal($this->quantity * Money::minor($this->unit_price));
    }

    public function addOn()
    {
        return $this->belongsTo(AddOn::class);
    }
}
