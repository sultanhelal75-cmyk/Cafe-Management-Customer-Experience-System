@extends('layouts.app')
@section('title', 'Forgot password')
@section('content')
<div class="auth-card card mx-auto"><div class="card-body p-4 p-md-5">
    <p class="eyebrow">LET'S GET YOU BACK IN</p><h1 class="h2">Forgot your password?</h1>
    <p class="text-secondary">Enter your email address to request a password reset link.</p>
    <x-form-errors />
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-form-input name="email" label="Email address" type="email" autocomplete="email" maxlength="254" required autofocus />
        <button class="btn btn-primary w-100" type="submit">Send reset link</button>
    </form>
    <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}">Back to login</a></p>
</div></div>
@endsection
