<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index()
    {
        return view('stock.suppliers', ['suppliers' => Supplier::orderBy('name')->paginate(15)]);
    }

    public function save(Request $request, ?Supplier $supplier = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('suppliers')->ignore($supplier?->id)],
            'contact' => ['required', 'string', 'max:160'],
        ]);
        if ($supplier) {
            $supplier->updateDetails($data);
        } else {
            Supplier::create($data);
        }

        return back()->with('status', 'Supplier saved.');
    }
}
