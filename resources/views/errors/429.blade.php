@extends('layouts.app')
@section('title', '429')
@section('content')
<section class="auth-card mx-auto card"><div class="card-body p-5">
    <p class="eyebrow">429</p><h1 class="h3">Too many requests. Please wait a moment and try again.</h1>
    <a class="btn btn-primary mt-3" href="{{ route('home') }}">Return home</a>
</div></section>
@endsection
