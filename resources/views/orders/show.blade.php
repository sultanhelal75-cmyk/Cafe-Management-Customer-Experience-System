@extends('layouts.app')
@section('title',$order->number)
@section('content')
<p class="eyebrow">{{ $order->order_type==='pickup'?'SCHEDULED PICKUP':'COUNTER ORDER' }}</p>
<h1>{{ $order->number }}</h1>
<p>
    Status <strong>{{ ucfirst($order->status) }}</strong> · Payment <strong>{{ ucfirst($order->payment_status) }}</strong>
    @if($order->pickup_at) · Pickup {{ $order->pickup_at->format('d M Y H:i') }} (Dhaka) @endif
</p>
<x-form-errors />
<div class="row g-4">
    <div class="col-lg-8">
        @include('orders._summary')
        @include('orders._care')
        <div class="card p-4 mt-4">
            <h2 class="h5">Live tracking link</h2>
            <a class="text-break" href="{{ route('orders.track',$order->tracking_token) }}">{{ route('orders.track',$order->tracking_token) }}</a>
            <small class="text-secondary mt-2">Keep this link private. Anyone with it can view this order's items and progress{{ $order->customer_id?'':' and paid receipt' }}.</small>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card p-4">
            <h2 class="h5">{{ $staff?'Counter actions':'Your pickup' }}</h2>
            @if($staff)
                <p>{{ $order->customer_name?:'Walk-in customer' }}<br>{{ $order->customer_phone }}</p>
                @if($order->status==='pending' && $order->payment_status==='unpaid')
                    <a class="btn btn-outline-primary mb-3" href="{{ route('counter.orders.edit',$order) }}">Edit items / pickup</a>
                    @if($order->reward)
                        <small class="mb-3">Saving edits returns this reward to the card and uses the current prices.</small>
                    @endif
                @endif
                @if(in_array($order->status,['pending','preparing','ready']))
                    <form method="POST" action="{{ route('counter.orders.status',$order) }}" class="mb-3">
                        @csrf @method('PATCH')
                        <label for="next-status" class="form-label">Next status</label>
                        <select class="form-select mb-2" name="status" id="next-status">
                            @if($order->status==='pending')
                                <option value="preparing">Preparing</option>
                            @elseif($order->status==='preparing')
                                <option value="ready">Ready</option>
                            @else
                                <option value="completed">Completed (payment required)</option>
                            @endif
                            @if($order->payment_status==='unpaid')
                                <option value="cancelled">Cancel unpaid order</option>
                            @endif
                        </select>
                        <button class="btn btn-primary">Update status</button>
                    </form>
                @endif
                @if($order->payment_status==='unpaid' && $order->status!=='cancelled')
                    <hr>
                    <h3 class="h6">Record payment received</h3>
                    <form method="POST" action="{{ route('counter.orders.payment',$order) }}">
                        @csrf
                        <label class="form-label" for="payment-method">Method</label>
                        <select class="form-select mb-3" name="payment_method" id="payment-method">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="mobile">Mobile payment</option>
                        </select>
                        <x-form-input name="tendered_amount" label="Cash received (BDT, cash only)" type="number" min="0" max="100000000" step="0.01" />
                        <button class="btn btn-outline-primary">Confirm received payment</button>
                        <p class="small text-secondary mt-2">Record payments you have already received. This form does not charge a card or mobile account.</p>
                    </form>
                @endif
            @else
                @if(!in_array($order->status,['cancelled','completed']))
                    <p>Please collect your order at the selected time. @if($order->payment_status==='unpaid') Pay at the counter. @endif</p>
                @endif
                @if($order->status==='pending' && $order->payment_status==='unpaid')
                    <form method="POST" action="{{ route('orders.cancel',$order) }}">
                        @csrf @method('PATCH')
                        <button class="btn btn-outline-danger">Cancel this pre-order</button>
                    </form>
                @endif
            @endif
            @if($order->payment_status==='paid')
                <p class="mt-3 mb-1">Method · {{ $order->payment_method }}</p>
                <p class="mb-1">Received · BDT {{ $order->tendered_amount }}</p>
                <p>Change · BDT {{ $order->change_amount }}</p>
            @endif
        </div>
    </div>
</div>
@endsection
