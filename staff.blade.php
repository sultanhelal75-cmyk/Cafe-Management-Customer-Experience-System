@extends('layouts.app')
@section('title', 'Staff dashboard')
@section('content')
<p class="eyebrow">CREMA & CO. / STAFF</p>
<h1>Hello, {{ auth()->user()->name }}.</h1><p class="lead text-secondary">Ready for another good day at Crema.</p>
@include('dashboards.partials.account')
<a class="btn btn-primary mt-4" href="{{ route('profile.edit') }}">Manage my account</a>
<div class="d-flex gap-3 flex-wrap mt-4"><a class="btn btn-outline-primary" href="{{ route('counter.orders.create') }}">New counter order</a><a class="btn btn-outline-primary" href="{{ route('counter.orders.index') }}">Order board</a><a class="btn btn-outline-primary" href="{{ route('counter.availability') }}">Update availability</a></div>
@include('dashboards.partials.operations')
@endsection
