@extends('layouts.app')
@section('title','Sales report')
@section('content')
<p class="eyebrow">CAFE PERFORMANCE</p>
<h1 class="brand-heading">Sales and revenue</h1>
<p>Completed, paid orders by payment date in Dhaka. All amounts in BDT. Net revenue excludes VAT.</p>
<x-form-errors />
<form method="GET" class="d-flex flex-wrap gap-3 align-items-end mb-3" action="{{ route('reports') }}">
    <x-form-input name="from" label="From" type="date" :value="$from" required />
    <x-form-input name="to" label="Through" type="date" :value="$to" required />
    <button class="btn btn-primary mb-3">Apply dates</button>
</form>
<div class="row g-3 mb-4">
    @foreach($totals as $label=>$value)
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card p-3 h-100">
                <small class="text-secondary">{{ $label }}</small>
                <strong class="fs-5 text-break">{{ $value }}</strong>
            </div>
        </div>
    @endforeach
</div>
@if(!$totals['Orders'])
    <p class="alert alert-info">No paid, completed orders in this period.</p>
@else
    <div class="row g-4">
        @foreach(['Payment methods'=>$methods,'Daily totals'=>$days] as $heading=>$rows)
            <section class="col-lg-6">
                <h2 class="h4">{{ $heading }}</h2>
                <div class="card table-responsive mb-3">
                    <table class="table mb-0">
                        <thead><tr><th>{{ $heading==='Daily totals'?'Date':'Method' }}</th><th>Orders</th><th>Net revenue</th><th>Collected</th></tr></thead>
                        <tbody>
                            @foreach($rows as $row)
                                <tr>
                                    <td>{{ $row->sale_date??ucfirst($row->payment_method) }}</td><td>{{ $row->tickets }}</td>
                                    <td>{{ \App\Support\Money::decimal($row->gross-$row->discounts) }}</td>
                                    <td>{{ \App\Support\Money::decimal($row->collected) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($rows===$days){{ $days->links() }}@endif
            </section>
        @endforeach
    </div>
    <h2 class="h3 mt-4">Best sellers</h2>
    <p>Ranked by units sold, then net revenue. Combos count as one product. Add-on revenue stays with the product.</p>
    <div class="row g-4">
        @foreach(['Product'=>$products,'Category'=>$categories] as $label=>$rows)
            <section class="col-lg-6">
                <div class="card table-responsive mb-3">
                    <table class="table mb-0">
                        <thead><tr><th>{{ $label }}</th><th>Units</th><th>Net revenue</th></tr></thead>
                        <tbody>
                            @foreach($rows as $row)
                                <tr><td>{{ $row->label }}</td><td>{{ $row->units }}</td><td>{{ \App\Support\Money::decimal($row->revenue) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($rows===$products){{ $products->links() }}@endif
            </section>
        @endforeach
    </div>
@endif
@endsection
