@extends('layouts.app')
@section('title',$item->name)
@section('content')
@include('stock._nav')
<h1 class="brand-heading">{{ $item->name }}</h1>
<p class="lead">{{ $item->quantity }} {{ $item->unit }} on hand · Reorder at {{ $item->reorder_level }} {{ $item->unit }}
    @if($item->needsRestock())<span class="badge text-bg-warning">Low stock</span>@endif
</p>
@if(auth()->user()->role==='admin')
    <details class="mb-3">
        <summary>Change item name or reorder level</summary>
        <form class="d-flex flex-wrap align-items-end gap-3 my-3" method="POST" action="{{ route('inventory.update',$item) }}">
            @csrf @method('PATCH')
            <x-form-input name="name" label="Name" :value="$item->name" maxlength="100" required />
            <x-form-input name="reorder_level" label="Reorder level" type="number" :value="$item->reorder_level" step="0.001" min="0" required />
            <button class="btn btn-outline-primary mb-3">Update</button>
        </form>
    </details>
@endif
<div class="row g-4">
    <div class="col-md-6">
        <section class="card p-4 h-100">
            <h2 class="h4">Receive a delivery</h2>
            @if($suppliers->isEmpty())
                <p>An admin must <a href="{{ route('suppliers') }}">add a supplier</a> first.</p>
            @else
                <form method="POST" action="{{ route('inventory.receive',$item) }}">
                    @csrf
                    <label for="supplier_id" class="form-label">Supplier</label>
                    <select class="form-select mb-3" id="supplier_id" name="supplier_id" required>
                        <option value="">Select supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(old('supplier_id')==$supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                    <x-form-input name="quantity" id="received" label="Quantity ({{ $item->unit }})" type="number" min="0.001" step="0.001" required />
                    <x-form-input name="unit_cost" label="Cost per {{ $item->unit }} (BDT)" type="number" min="0" step="0.01" required />
                    <x-form-input name="received_at" label="Date received" type="date" :value="today()->toDateString()" :max="today()->toDateString()" required />
                    <button class="btn btn-primary">Confirm delivery</button>
                </form>
            @endif
        </section>
    </div>
    <div class="col-md-6">
        <form method="POST" class="card p-4 h-100" action="{{ route('inventory.waste',$item) }}">
            @csrf
            <h2 class="h4">Waste and spoilage</h2>
            <x-form-input name="quantity" id="wasted" label="Quantity ({{ $item->unit }})" type="number" min="0.001" step="0.001" required />
            <x-form-input name="reason" label="Reason" maxlength="255" required />
            <x-form-input name="recorded_at" label="Date of loss" type="date" :value="today()->toDateString()" :max="today()->toDateString()" required />
            <p class="small text-secondary">This quantity will be removed from the available balance.</p>
            <button class="btn btn-outline-danger mt-auto">Record waste</button>
        </form>
    </div>
</div>
<h2 class="h4 mt-5">Stock movements</h2>
<div class="card table-responsive mb-3">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Date</th><th>Source</th><th>Change ({{ $item->unit }})</th><th>Balance</th><th>Recorded by</th></tr></thead>
        <tbody>
            @foreach($movements as $move)
                <tr>
                    <td>{{ $move->date }}</td>
                    <td>{{ ucfirst($move->kind) }}
                        @if($move->order)<a href="{{ route('counter.orders.show',$move->order) }}">{{ $move->order->number }}</a>@endif
                        @if($move->restockRecord)
                            <div>{{ $move->restockRecord->supplier->name }} · BDT {{ $move->restockRecord->unit_cost }} per {{ $item->unit }}</div>
                        @endif
                        @if($move->wasteRecord)<div class="text-break">{{ $move->wasteRecord->reason }}</div>@endif
                    </td>
                    <td>{{ $move->change>0?'+':'' }}{{ $move->change }}</td><td>{{ $move->balance }}</td>
                    <td>{{ $move->user?->name??'System' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
{{ $movements->links() }}
@endsection
