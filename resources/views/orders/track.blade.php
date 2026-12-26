@extends('layouts.app')
@section('title','Track '.$order->number)
@section('content')
<section class="hero rounded-4 p-4 mb-4" data-order-live="{{ route('orders.live',$order->tracking_token) }}"><p class="eyebrow">A LITTLE CLOSER TO YOUR COFFEE</p><h1 class="brand-heading">{{ $order->number }}</h1><p class="fs-4">Status: <strong id="tracking-status">{{ ucfirst($order->status) }}</strong></p><p>Payment: <span id="tracking-payment">{{ ucfirst($order->payment_status) }}</span>@if($order->pickup_at) · Pickup {{ $order->pickup_at->format('d M Y H:i') }} (Dhaka)@endif</p><p class="small mb-0" id="tracking-refresh">Updates automatically every 5 seconds.</p></section>
@include('orders._summary')
@if(!$order->customer_id)
<a class="btn btn-primary mt-3" data-walk-in-receipt @if($order->payment_status!=='paid') hidden @endif href="{{ route('receipt.walkin',$order->tracking_token) }}">View digital receipt</a>
@endif
@endsection
