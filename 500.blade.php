@extends('layouts.app')
@section('title', '500')
@section('content')
<section class="auth-card mx-auto card"><div class="card-body p-5">
    <p class="eyebrow">500</p><h1 class="h3">Something went wrong. Please try again shortly.</h1>
    <a class="btn btn-primary mt-3" href="{{ route('home') }}">Return home</a>
</div></section>
@endsection
