@extends('layouts.app')
@section('title','Daily closing')
@section('content')
<p class="eyebrow">CASH DRAWER</p>
<h1 class="brand-heading">Daily closing</h1>
<p>Expected cash equals opening cash plus cash sales after change. Card and mobile payments are excluded.</p>
<x-form-errors />
<form method="POST" class="card p-4 mb-4" action="{{ route('closings.store') }}">
    @csrf
    <div class="row">
        <div class="col-md-4"><x-form-input name="date" label="Business day (Dhaka)" type="date" :max="today()->toDateString()" :value="today()->toDateString()" required /></div>
        <div class="col-md-4"><x-form-input name="opening_cash" label="Opening cash (BDT)" type="number" step="0.01" min="0" required /></div>
        <div class="col-md-4"><x-form-input name="counted_cash" label="Counted cash (BDT)" type="number" step="0.01" min="0" required /></div>
    </div>
    <label class="mb-3"><input type="checkbox" class="form-check-input me-2" name="confirm" value="1" required>I have finished taking payments. Closing this date will block further payments for the day.</label>
    <button class="btn btn-primary align-self-start">Close day and reconcile</button>
</form>
<h2 class="h4">Closing history</h2>
<p class="small text-secondary">A negative difference means cash is short. A positive difference means there is extra cash.</p>
<div class="card table-responsive mb-3">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Date</th><th>Closed by</th><th>Orders</th><th>Opening</th><th>Cash sales</th><th>Expected</th><th>Counted</th><th>Difference</th></tr></thead>
        <tbody>
            @forelse($closings as $closing)
                <tr>
                    <td>{{ $closing->date }}</td><td>{{ $closing->user->name }}</td><td>{{ $closing->orders_count }}</td>
                    <td>{{ $closing->opening_cash }}</td><td>{{ $closing->cash_sales }}</td><td>{{ $closing->expected_cash }}</td>
                    <td>{{ $closing->counted_cash }}</td>
                    <td class="fw-semibold {{ $closing->difference!=0?'text-danger':'text-success' }}">{{ $closing->difference }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No days closed yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $closings->links() }}
@endsection
