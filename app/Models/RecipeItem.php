<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecipeItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quantity_per_unit' => 'decimal:3'];
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }
}
