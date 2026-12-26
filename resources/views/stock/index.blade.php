@extends('layouts.app')
@section('title','Inventory')
@section('content')
@include('stock._nav')
<h1 class="brand-heading mb-4">{{ request()->boolean('low')?'Low stock':'Ingredients and supplies' }}</h1>
<div class="row g-4">
    <div class="{{ auth()->user()->role==='admin'?'col-lg-8':'col-12' }}">
        <div class="card table-responsive mb-3">
            <table class="table align-middle mb-0">
                <thead><tr><th>Item</th><th>On hand</th><th>Reorder at</th><th>Stock status</th></tr></thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td><a href="{{ route('inventory.show',$item) }}">{{ $item->name }}</a><small class="d-block text-secondary">{{ ucfirst($item->item_type) }}</small></td>
                            <td>{{ $item->quantity }} {{ $item->unit }}</td>
                            <td>{{ $item->reorder_level }} {{ $item->unit }}</td>
                            <td>@if($item->needsRestock())<span class="badge text-bg-warning">Low stock</span>@else In stock @endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-4">{{ request()->boolean('low')?'No items need restocking.':'No inventory yet. An administrator can add the first item.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $items->links() }}
        <p class="small text-secondary">Open an item to receive deliveries, log waste or review movements. Stock is deducted when an order is completed.</p>
    </div>
    @if(auth()->user()->role==='admin')
        <div class="col-lg-4">
            <form class="card p-4" method="POST" action="{{ route('inventory.store') }}">
                @csrf
                <h2 class="h4 mb-3">Add stock item</h2>
                <x-form-input name="name" label="Item name" required maxlength="100" />
                <label for="item_type" class="form-label">Type</label>
                <select name="item_type" id="item_type" class="form-select mb-3">
                    <option value="ingredient">Ingredient</option><option value="supply" @selected(old('item_type')==='supply')>Supply</option>
                </select>
                <x-form-input name="unit" label="Unit (g, ml, pieces)" required maxlength="20" help="Use this same unit in recipes and deliveries." />
                <x-form-input name="quantity" type="number" label="Opening balance" value="0" step="0.001" min="0" required />
                <x-form-input name="reorder_level" type="number" label="Reorder at" value="0" step="0.001" min="0" required />
                <button class="btn btn-primary">Save stock item</button>
            </form>
        </div>
    @endif
</div>
@endsection
