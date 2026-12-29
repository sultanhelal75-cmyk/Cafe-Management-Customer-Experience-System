@extends('layouts.app')
@section('title', 'Admin dashboard')
@section('content')
<p class="eyebrow">CREMA & CO. / ADMIN</p>
<h1>Welcome, {{ auth()->user()->name }}.</h1><p class="lead text-secondary">Your cafe starts with good people.</p>
@include('dashboards.partials.account')
<div class="d-flex gap-3 flex-wrap mt-4"><a class="btn btn-primary" href="{{ route('profile.edit') }}">Manage my account</a><a class="btn btn-outline-primary" href="{{ route('staff.dashboard') }}">Staff workspace</a></div>
<div class="d-flex gap-3 flex-wrap mt-4"><a class="btn btn-outline-primary" href="{{ route('admin.menu.index') }}">Manage menu</a><a class="btn btn-outline-primary" href="{{ route('admin.addons.index') }}">Manage add-ons</a><a class="btn btn-outline-primary" href="{{ route('admin.promotions.index') }}">Happy hours & coupons</a><a class="btn btn-outline-primary" href="{{ route('counter.orders.index') }}">Counter orders</a></div>
@include('dashboards.partials.operations')
@endsection
