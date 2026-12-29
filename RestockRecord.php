<?php

namespace App\Models;

use App\Support\Quantity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class RestockRecord extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['unit_cost' => 'decimal:2', 'quantity' => 'decimal:3'];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public static function receiveStock(array $data, User $actor): void
    {
        DB::transaction(function () use ($data, $actor) {
            $item = InventoryItem::lockForUpdate()->findOrFail($data['inventory_item_id']);
            $record = self::create($data);
            $item->addStock(Quantity::milli($record->quantity), $actor, [
                'kind' => 'delivery', 'restock_record_id' => $record->id, 'date' => $record->received_at,
            ]);
        }, 3);
    }
}
