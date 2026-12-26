<?php

namespace App\Models;

use App\Support\Quantity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class InventoryItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'reorder_level' => 'decimal:3'];
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function recipeItems()
    {
        return $this->hasMany(RecipeItem::class);
    }

    public function addOns()
    {
        return $this->hasMany(AddOn::class);
    }

    public function restocks()
    {
        return $this->hasMany(RestockRecord::class);
    }

    public function wasteRecords()
    {
        return $this->hasMany(WasteRecord::class);
    }

    public function needsRestock(): bool
    {
        return Quantity::milli($this->quantity) <= Quantity::milli($this->reorder_level);
    }

    public function addStock(int $amount, User $actor, array $source): void
    {
        $this->changeStock($amount, $actor, $source);
    }

    public function deductStock(int $amount, ?User $actor, array $source): void
    {
        $this->changeStock(-$amount, $actor, $source);
    }

    // Callers lock the inventory row in the same transaction as the source record.
    private function changeStock(int $amount, ?User $actor, array $source): void
    {
        $balance = Quantity::milli($this->quantity) + $amount;
        if ($balance < 0) {
            throw ValidationException::withMessages(['quantity' => "Insufficient {$this->name}. Need ".Quantity::decimal(-$amount)." {$this->unit}, available {$this->quantity}."]);
        }
        if ($balance > 999999999999999) {
            throw ValidationException::withMessages(['quantity' => 'This stock balance is too large.']);
        }
        $this->update(['quantity' => Quantity::decimal($balance)]);
        $this->movements()->create($source + ['user_id' => $actor?->id, 'change' => Quantity::decimal($amount), 'balance' => $this->quantity]);
    }
}
