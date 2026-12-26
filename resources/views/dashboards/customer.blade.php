@extends('layouts.app')
@section('title', 'My dashboard')
@section('content')
<p class="eyebrow">YOUR LITTLE CORNER OF CREMA</p>
<h1>Welcome, {{ auth()->user()->name }}.</h1><p class="lead text-secondary">It's lovely to have you here.</p>
@include('dashboards.partials.account')
<a class="btn btn-primary mt-4" href="{{ route('profile.edit') }}">Manage my account</a>
<div class="d-flex gap-3 flex-wrap mt-4"><a class="btn btn-outline-primary" href="{{ route('menu') }}">Browse menu</a><a class="btn btn-outline-primary" href="{{ route('orders.create') }}">Schedule pickup</a><a class="btn btn-outline-primary" href="{{ route('orders.mine') }}">My orders</a><a class="btn btn-outline-primary" href="{{ route('loyalty') }}">My loyalty card</a></div>
@endsection
