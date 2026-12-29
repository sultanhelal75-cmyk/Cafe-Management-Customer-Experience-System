<?php

namespace App\Console\Commands;

use App\Models\AddOn;
use App\Models\InventoryItem;
use App\Models\MenuItem;
use App\Models\Supplier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedStockDemo extends Command
{
    protected $signature = 'cafe:stock-demo';

    protected $description = 'Link sample stock to the original demo menu in an empty stockroom';

    public function handle(): int
    {
        $recipes = [
            'Americano' => ['Coffee beans' => 18, 'Cup' => 1],
            'Cafe Latte' => ['Coffee beans' => 18, 'Milk' => 180, 'Cup' => 1],
            'Iced Dark Mocha' => ['Coffee beans' => 18, 'Milk' => 150, 'Chocolate sauce' => 20, 'Cup' => 1],
            'Strawberry Blush' => ['Strawberry puree' => 80, 'Cup' => 1],
            'Chocolate Brownie' => ['Brownie portion' => 1],
            'Classic Cheesecake' => ['Cheesecake slice' => 1],
        ];
        $extras = ['Extra espresso shot' => ['Coffee beans', 9], 'Caramel syrup' => ['Caramel syrup', 10]];
        $menu = MenuItem::where('kind', 'regular')->whereIn('name', array_keys($recipes))->get()->keyBy('name');
        $addons = AddOn::whereIn('name', array_keys($extras))->get()->keyBy('name');
        if (InventoryItem::exists() || Supplier::exists() || array_diff_key($recipes, $menu->all()) || array_diff_key($extras, $addons->all())) {
            $this->error('This demo needs the original cafe:demo menu and an empty inventory and supplier list. Nothing changed.');

            return self::FAILURE;
        }
        DB::transaction(function () use ($recipes, $extras, $menu, $addons) {
            Supplier::create(['name' => 'Demo Coffee Supply', 'contact' => 'demo@example.test']);
            $stock = [];

            foreach ([
                ['Coffee beans', 'g', 1000, 200], ['Milk', 'ml', 5000, 1000], ['Chocolate sauce', 'ml', 500, 50],
                ['Strawberry puree', 'g', 500, 100], ['Caramel syrup', 'ml', 250, 50], ['Cup', 'pieces', 50, 10],
                ['Brownie portion', 'pieces', 10, 3], ['Cheesecake slice', 'pieces', 5, 5],
            ] as [$name,$unit,$amount,$level]) {
                $item = InventoryItem::create(['name' => $name, 'unit' => $unit, 'quantity' => $amount,
                    'item_type' => $name === 'Cup' ? 'supply' : 'ingredient', 'reorder_level' => $level]);
                $item->movements()->create(['kind' => 'opening', 'date' => today()->toDateString(), 'change' => $amount, 'balance' => $amount]);
                $stock[$name] = $item->id;
            }

            foreach ($recipes as $name => $ingredients) {
                foreach ($ingredients as $ingredient => $qty) {
                    $menu[$name]->recipeItems()->create(['inventory_item_id' => $stock[$ingredient], 'quantity_per_unit' => $qty]);
                }
            }

            foreach ($extras as $name => [$ingredient,$qty]) {
                $addons[$name]->inventory_item_id = $stock[$ingredient];
                $addons[$name]->stock_quantity = $qty;
                $addons[$name]->save();
            }
        });
        $this->info('Demo stock and recipes added. Open Inventory on the dashboard.');

        return self::SUCCESS;
    }
}
