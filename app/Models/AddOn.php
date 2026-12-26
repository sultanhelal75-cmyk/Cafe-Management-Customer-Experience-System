<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AddOn extends Model
{
    protected $fillable = ['name', 'extra_price', 'is_available'];

    protected function casts(): array
    {
        return ['stock_quantity' => 'decimal:3', 'extra_price' => 'decimal:2', 'is_available' => 'boolean'];
    }

    public function updatePrice(string $price): void
    {
        $this->update(['extra_price' => $price]);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
