<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AddOn;
use Illuminate\Http\Request;

class AddOnController extends Controller
{
    public function index()
    {
        return view('admin.addons.index', ['addons' => AddOn::orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        AddOn::create($this->data($r));

        return back()->with('status', 'Add-on created. Assign it to drinks using the menu editor.');
    }

    public function update(Request $r, AddOn $addOn)
    {
        $addOn->update($this->data($r));

        return back()->with('status', 'Add-on updated.');
    }

    private function data(Request $r): array
    {
        return $r->validate(['name' => ['required', 'string', 'max:80'], 'extra_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:2000'], 'is_available' => ['required', 'boolean']]);
    }
}
