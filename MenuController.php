<?php

namespace App\Http\Controllers;

use App\Models\DigitalMenu;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    private function catalog(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:80'], 'category' => ['nullable', Rule::in(MenuItem::CATEGORIES)]]);

        return MenuItem::with(['components', 'addOns'])->whereNotNull('digital_menu_id')->when($data['q'] ?? null, fn ($q, $value) => $q->where('name', 'like', '%'.$value.'%'))->when($data['category'] ?? null, fn ($q, $value) => $q->where('category', $value))->orderBy('category')->orderBy('name')->get();
    }

    public function index(Request $request)
    {
        return view('menu.index', ['menu' => DigitalMenu::current(), 'items' => $this->catalog($request), 'categories' => MenuItem::CATEGORIES]);
    }

    public function live(Request $request)
    {
        return response()->json(['html' => view('menu._cards', ['items' => $this->catalog($request)])->render(), 'checked_at' => now()->format('H:i:s')]);
    }

    public function show(MenuItem $menuItem)
    {
        abort_unless($menuItem->digital_menu_id, 404);
        $menuItem->load(['components', 'addOns']);

        return view('menu.show', ['item' => $menuItem, 'pairings' => $menuItem->suggestPairing()]);
    }

    public function qr()
    {
        return view('menu.qr', ['menu' => DigitalMenu::current()]);
    }

    public function svg()
    {
        try {
            $svg = DigitalMenu::current()->generateQR();
        } catch (\InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => 'attachment; filename="Crema_Co_Menu_QR.svg"']);
    }
}
