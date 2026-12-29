<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    public const CATEGORIES = ['Hot Drinks', 'Cold Drinks', 'Desserts', 'Combos'];

    protected $fillable = ['digital_menu_id', 'kind', 'name', 'category', 'description', 'price', 'vat_rate', 'is_available'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'vat_rate' => 'decimal:2', 'is_available' => 'boolean'];
    }

    public function menu()
    {
        return $this->belongsTo(DigitalMenu::class, 'digital_menu_id');
    }

    public function components()
    {
        return $this->belongsToMany(MenuItem::class, 'combo_menu_item', 'combo_id', 'menu_item_id');
    }

    public function addOns()
    {
        return $this->belongsToMany(AddOn::class, 'add_on_menu_item', 'menu_item_id', 'add_on_id');
    }

    public function pairings()
    {
        return $this->belongsToMany(MenuItem::class, 'menu_item_pairings', 'menu_item_id', 'dessert_id');
    }

    public function effectiveAvailable(): bool
    {
        return $this->is_available && ($this->kind !== 'combo' || ($this->components->count() >= 2 && $this->components->every(fn ($item) => $item->kind === 'regular' && $item->is_available)));
    }

    public function setAvailability(bool $available): void
    {
        $this->update(['is_available' => $available]);
    }

    public function updatePrice(string $price, string $vatRate): void
    {
        $this->update(['price' => $price, 'vat_rate' => $vatRate]);
    }

    public function suggestPairing()
    {
        return $this->pairings()->whereNotNull('digital_menu_id')->where('category', 'Desserts')->where('is_available', true)->get();
    }

    public function recipeItems()
    {
        return $this->hasMany(RecipeItem::class, 'menu_item_id');
    }
}
