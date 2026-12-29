@extends('layouts.app')
@section('title','Scan our menu')
@section('content')
<div class="card auth-card mx-auto text-center"><div class="card-body p-4"><p class="eyebrow">GOOD COFFEE, ONE SCAN AWAY</p><h1 class="brand-heading">{{ $menu->name }}</h1><img class="qr-image" src="{{ route('menu.qr.svg') }}" alt="QR code opening the Crema and Co. digital menu"><p class="text-break small">{{ $menu->qr_url }}</p><a class="btn btn-primary" href="{{ route('menu.qr.svg') }}" download>Download QR (SVG)</a><a class="btn btn-outline-primary" href="{{ route('menu') }}">Open menu</a></div></div>
@endsection
