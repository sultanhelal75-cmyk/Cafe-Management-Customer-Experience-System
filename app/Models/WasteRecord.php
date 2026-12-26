<?php

namespace App\Models;

use App\Support\Quantity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class WasteRecord extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public static function recordWaste(array $data, User $actor): void
    {
        DB::transaction(function () use ($data, $actor) {
            $item = InventoryItem::lockForUpdate()->findOrFail($data['inventory_item_id']);
            $record = self::create($data);
            $item->deductStock(Quantity::milli($record->quantity), $actor, [
                'kind' => 'waste', 'waste_record_id' => $record->id, 'date' => $record->recorded_at,
            ]);
        }, 3);
    }
}
