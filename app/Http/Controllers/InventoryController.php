<?php

namespace App\Http\Controllers;

use App\Models\AddOn;
use App\Models\InventoryItem;
use App\Models\MenuItem;
use App\Models\RecipeItem;
use App\Models\RestockRecord;
use App\Models\Supplier;
use App\Models\WasteRecord;
use App\Support\Quantity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    private const AMOUNT = ['required', 'regex:/^\d{1,9}(\.\d{1,3})?$/D', 'numeric', 'min:0.001'];

    private const LEVEL = ['required', 'regex:/^\d{1,9}(\.\d{1,3})?$/D'];

    public function index(Request $request)
    {
        $items = InventoryItem::when($request->boolean('low'), fn ($q) => $q->whereColumn('quantity', '<=', 'reorder_level'))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('stock.index', compact('items'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:inventory_items'],
            'item_type' => ['required', 'in:ingredient,supply'],
            'unit' => ['required', 'string', 'max:20'],
            'quantity' => self::LEVEL, 'reorder_level' => self::LEVEL,
        ]);
        $item = DB::transaction(function () use ($data, $request) {
            $initial = Quantity::milli($data['quantity']);
            $data['quantity'] = 0;
            $item = InventoryItem::create($data);
            $item->addStock($initial, $request->user(), ['kind' => 'opening', 'date' => today()->toDateString()]);

            return $item;
        });

        return redirect()->route('inventory.show', $item)->with('status', 'Opening balance saved.');
    }

    public function show(InventoryItem $item)
    {
        return view('stock.show', [
            'item' => $item, 'suppliers' => Supplier::orderBy('name')->get(),
            'movements' => $item->movements()->with('user', 'order', 'restockRecord.supplier', 'wasteRecord')->latest('id')->paginate(20),
        ]);
    }

    public function update(Request $request, InventoryItem $item)
    {
        $item->update($request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('inventory_items')->ignore($item)],
            'reorder_level' => self::LEVEL,
        ]));

        return back()->with('status', 'Stock details updated.');
    }

    public function receive(Request $request, InventoryItem $item)
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'quantity' => self::AMOUNT, 'unit_cost' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/D'],
            'received_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        RestockRecord::receiveStock($data + ['inventory_item_id' => $item->id], $request->user());

        return back()->with('status', 'Delivery added to stock.');
    }

    public function waste(Request $request, InventoryItem $item)
    {
        $data = $request->validate([
            'quantity' => self::AMOUNT, 'reason' => ['required', 'string', 'max:255'],
            'recorded_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        WasteRecord::recordWaste($data + ['inventory_item_id' => $item->id], $request->user());

        return back()->with('status', 'Waste recorded and balance updated.');
    }

    public function recipes()
    {
        return view('stock.recipes', [
            'products' => MenuItem::where('kind', 'regular')->with('recipeItems.inventoryItem')->orderBy('name')->get(),
            'extras' => AddOn::with('inventoryItem')->orderBy('name')->get(),
            'stock' => InventoryItem::orderBy('name')->get(),
        ]);
    }

    public function recipe(Request $request)
    {
        $data = $request->validate([
            'menu_item_id' => ['required', 'integer', Rule::exists('menu_items', 'id')->where('kind', 'regular')],
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'quantity_per_unit' => self::AMOUNT,
        ]);
        DB::transaction(function () use ($data) {
            $product = MenuItem::where('kind', 'regular')->lockForUpdate()->findOrFail($data['menu_item_id']);
            $product->recipeItems()->updateOrCreate(
                ['inventory_item_id' => $data['inventory_item_id']],
                ['quantity_per_unit' => $data['quantity_per_unit']]
            );
        });

        return back()->with('status', 'Recipe updated for future orders.');
    }

    public function remove(RecipeItem $recipe)
    {
        $recipe->delete();

        return back()->with('status', 'Ingredient removed from future orders.');
    }

    public function extra(Request $request)
    {
        $data = $request->validate([
            'add_on_id' => ['required', 'integer', 'exists:add_ons,id'],
            'inventory_item_id' => ['nullable', 'integer', 'exists:inventory_items,id'],
            'stock_quantity' => ['exclude_if:inventory_item_id,null', ...self::AMOUNT],
        ]);
        $extra = AddOn::findOrFail($data['add_on_id']);
        $extra->inventory_item_id = $data['inventory_item_id'] ?? null;
        $extra->stock_quantity = $extra->inventory_item_id ? $data['stock_quantity'] : 0;
        $extra->save();

        return back()->with('status', 'Add-on usage updated for future orders.');
    }
}
