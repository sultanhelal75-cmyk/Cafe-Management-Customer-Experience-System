<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['change' => 'decimal:3', 'balance' => 'decimal:3'];
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function restockRecord()
    {
        return $this->belongsTo(RestockRecord::class);
    }

    public function wasteRecord()
    {
        return $this->belongsTo(WasteRecord::class);
    }
}
