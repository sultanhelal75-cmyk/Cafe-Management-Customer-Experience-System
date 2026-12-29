<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuItemRequest;
use App\Models\AddOn;
use App\Models\Combo;
use App\Models\DigitalMenu;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuItemController extends Controller
{
    public function index()
    {
        return view('admin.menu.index', ['items' => MenuItem::with('components')->orderBy('category')->orderBy('name')->get()]);
    }

    public function create(Request $r)
    {
        return $this->form(new MenuItem(['kind' => $r->query('kind') === 'combo' ? 'combo' : 'regular', 'is_available' => true, 'vat_rate' => '0.00']));
    }

    public function edit(MenuItem $menuItem)
    {
        return $this->form($menuItem->load(['components', 'addOns', 'pairings']));
    }

    private function form(MenuItem $item)
    {
        return view('admin.menu.form', ['item' => $item, 'components' => MenuItem::where('kind', 'regular')->orderBy('name')->get(), 'addons' => AddOn::orderBy('name')->get(), 'desserts' => MenuItem::where('category', 'Desserts')->where('id', '!=', $item->id ?? 0)->get()]);
    }

    public function store(MenuItemRequest $r)
    {
        DB::transaction(function () use ($r) {
            $item = $r->input('kind') === 'combo' ? new Combo : new MenuItem;
            $this->persist($item, $r);
        });

        return redirect()->route('admin.menu.index')->with('status', 'Menu item created.');
    }

    public function update(MenuItemRequest $r, MenuItem $menuItem)
    {
        DB::transaction(function () use ($r, $menuItem) {
            $item = MenuItem::lockForUpdate()->findOrFail($menuItem->id);
            $this->persist($item, $r);
        });

        return redirect()->route('admin.menu.index')->with('status', 'Menu item updated. Existing orders retain their recorded prices.');
    }

    private function persist(MenuItem $item, MenuItemRequest $r): void
    {
        $item->fill($r->safe()->only(['kind', 'name', 'category', 'description', 'price', 'vat_rate', 'is_available']));
        $item->digital_menu_id = DigitalMenu::current()->id;
        $item->save();
        $item->components()->sync($r->input('component_ids', []));
        $item->addOns()->sync($r->input('addon_ids', []));
        $item->pairings()->sync(array_diff($r->input('pairing_ids', []), [$item->id]));
    }

    public function availability(Request $r, MenuItem $menuItem)
    {
        $data = $r->validate(['is_available' => ['required', 'boolean']]);
        $menuItem->setAvailability((bool) $data['is_available']);

        return back()->with('status', 'Availability updated. Open menus refresh within 5 seconds.');
    }

    public function settings()
    {
        return view('admin.menu.settings', ['menu' => DigitalMenu::current()]);
    }

    public function saveSettings(Request $r)
    {
        DigitalMenu::current()->update($r->validate(['name' => ['required', 'string', 'max:100'], 'tagline' => ['required', 'string', 'max:150']]));

        return back()->with('status', 'Brand settings updated.');
    }
}
