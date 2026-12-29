@extends('layouts.app')
@section('title','Recipes and add-ons')
@section('content')
@include('stock._nav')
<h1 class="brand-heading">Recipes and add-ons</h1>
<p>Use quantities for one serving. A combo uses each component’s recipe once. Only linked items deduct stock. Changes apply to new or edited orders.</p>
@if($stock->isEmpty())
    <p class="alert alert-info">Start by adding ingredients or supplies in <a href="{{ route('inventory') }}">inventory</a>.</p>
@else
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <form class="card p-4 h-100" method="POST" action="{{ route('recipes.save') }}">
                @csrf
                <h2 class="h4">Menu recipe</h2>
                <p>Save the same menu and stock item again to replace its quantity.</p>
                <label class="form-label" for="product">Regular menu item</label>
                <select name="menu_item_id" class="form-select mb-3" id="product" required>
                    <option value="">Select item</option>
                    @foreach($products as $product)<option value="{{ $product->id }}" @selected(old('menu_item_id')==$product->id)>{{ $product->name }}</option>@endforeach
                </select>
                <label class="form-label" for="material">Ingredient or supply</label>
                <select name="inventory_item_id" class="form-select mb-3" id="material" required>
                    <option value="">Select stock</option>
                    @foreach($stock as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->unit }})</option>@endforeach
                </select>
                <x-form-input name="quantity_per_unit" label="Quantity per serving" type="number" step="0.001" min="0.001" required />
                <button class="btn btn-primary mt-auto">Save recipe item</button>
            </form>
        </div>
        <div class="col-md-6">
            <form class="card p-4 h-100" method="POST" action="{{ route('recipes.extra') }}">
                @csrf
                <h2 class="h4">Add-on usage</h2>
                <p>Each add-on can use one stock item. Unlink it to stop deducting stock.</p>
                <label class="form-label" for="extra">Add-on</label>
                <select name="add_on_id" class="form-select mb-3" id="extra" required>
                    <option value="">Select add-on</option>
                    @foreach($extras as $extra)<option value="{{ $extra->id }}">{{ $extra->name }}</option>@endforeach
                </select>
                <label class="form-label" for="extra-stock">Ingredient or supply</label>
                <select name="inventory_item_id" class="form-select mb-3" id="extra-stock">
                    <option value="">Unlink from stock</option>
                    @foreach($stock as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->unit }})</option>@endforeach
                </select>
                <x-form-input name="stock_quantity" label="Quantity per add-on" type="number" step="0.001" min="0.001" />
                <button class="btn btn-primary mt-auto">Save add-on usage</button>
            </form>
        </div>
    </div>
@endif
<h2 class="h4">Current usage</h2>
<div class="card table-responsive">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Product</th><th>Stock per serving</th></tr></thead>
        <tbody>
            @foreach($products as $product)
                <tr>
                    <td>{{ $product->name }}</td>
                    <td>
                        @forelse($product->recipeItems as $part)
                            <form class="d-flex flex-wrap gap-2 align-items-center" action="{{ route('recipes.remove',$part) }}" method="POST">
                                @csrf @method('DELETE')
                                {{ $part->inventoryItem->name }} · {{ $part->quantity_per_unit }} {{ $part->inventoryItem->unit }}
                                <button class="btn btn-link text-danger p-1">Remove</button>
                            </form>
                        @empty
                            No recipe yet
                        @endforelse
                    </td>
                </tr>
            @endforeach
            @foreach($extras as $extra)
                <tr>
                    <td>{{ $extra->name }} (add-on)</td>
                    <td>@if($extra->inventoryItem){{ $extra->inventoryItem->name }} · {{ $extra->stock_quantity }} {{ $extra->inventoryItem->unit }}@else Unlinked @endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
