@extends('layouts.app')
@section('title','Suppliers')
@section('content')
@include('stock._nav')
<h1 class="brand-heading">Suppliers</h1>
<p>To receive a delivery, open the stock item in <a href="{{ route('inventory') }}">inventory</a>.</p>
@if(auth()->user()->role==='admin')
    <form class="card p-4 mb-4" method="POST" action="{{ route('suppliers.store') }}">
        @csrf
        <h2 class="h5">New supplier</h2>
        <div class="row align-items-end">
            <div class="col-md-4"><x-form-input name="name" label="Supplier name" required maxlength="100" /></div>
            <div class="col-md-5"><x-form-input name="contact" label="Contact details" required maxlength="160" /></div>
            <div class="col-md-3"><button class="btn btn-primary mb-3">Add supplier</button></div>
        </div>
    </form>
@endif
@forelse($suppliers as $supplier)
    <article class="card p-3 mb-3">
        <h2 class="h5">{{ $supplier->name }}</h2>
        <p class="text-break">{{ $supplier->contact }}</p>
        @if(auth()->user()->role==='admin')
            <details>
                <summary>Edit supplier</summary>
                <form method="POST" class="row align-items-end g-3" action="{{ route('suppliers.update',$supplier) }}">
                    @csrf @method('PATCH')
                    <label class="col-md-4">Name<input class="form-control" name="name" value="{{ $supplier->name }}" maxlength="100" required></label>
                    <label class="col-md-5">Contact<input class="form-control" name="contact" value="{{ $supplier->contact }}" maxlength="160" required></label>
                    <div class="col-md-3"><button class="btn btn-outline-primary">Save changes</button></div>
                </form>
            </details>
        @endif
    </article>
@empty
    <p>No suppliers have been added.</p>
@endforelse
{{ $suppliers->links() }}
@endsection
