@extends('layouts.app')
@section('title', '403')
@section('content')
<section class="auth-card mx-auto card"><div class="card-body p-5">
    <p class="eyebrow">403</p><h1 class="h3">You do not have permission to open this page.</h1>
    <a class="btn btn-primary mt-3" href="{{ route('home') }}">Return home</a>
</div></section>
@endsection
