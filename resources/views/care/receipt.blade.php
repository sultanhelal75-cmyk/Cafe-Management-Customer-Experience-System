@extends('layouts.app')
@section('title',$order->receipt->number)
@section('content')
<article class="receipt mx-auto">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <p class="eyebrow">PAID · CREMA & CO.</p>
            <h1 class="h3 brand-heading">Receipt {{ $order->receipt->number }}</h1>
            <div>Order {{ $order->number }} · {{ $order->receipt->issued_at->format('d M Y, H:i') }} Dhaka</div>
        </div>
        <button type="button" class="btn btn-primary d-print-none" data-print-receipt>Print or save as PDF</button>
    </div>
    @include('orders._summary')
    <section class="card p-4 mt-3">
        <h2 class="h5">{{ ucfirst($order->payment_method) }} payment</h2>
        <div>Received BDT {{ $order->tendered_amount }} · Change BDT {{ $order->change_amount }}</div>
    </section>
    <p class="text-center my-4">Thank you for visiting Crema &amp; Co.</p>
</article>
@endsection
