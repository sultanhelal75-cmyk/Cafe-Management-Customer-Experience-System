@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<div class="auth-card card mx-auto"><div class="card-body p-4 p-md-5">
    <p class="eyebrow">WELCOME BACK</p><h1 class="h2">Your next coffee awaits.</h1>
    <p class="text-secondary">Log in to your Crema & Co. account.</p>
    <x-form-errors />
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-form-input name="email" label="Email address" type="email" autocomplete="email" maxlength="254" required autofocus />
        <x-form-input name="password" label="Password" type="password" autocomplete="current-password" required />
        <div class="d-flex flex-wrap gap-2 justify-content-between mb-4">
            <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" value="1" id="remember" @checked(old('remember'))><label class="form-check-label" for="remember">Remember me</label></div>
            <a href="{{ route('password.request') }}">Forgot password?</a>
        </div>
        <button class="btn btn-primary w-100" type="submit">Log in</button>
    </form>
    <p class="text-center mt-4 mb-0">New here? <a href="{{ route('register') }}">Create an account</a></p>
</div></div>
@endsection
