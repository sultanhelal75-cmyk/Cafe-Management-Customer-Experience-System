@extends('layouts.app')
@section('title', 'Create account')
@section('content')
<div class="auth-card card mx-auto"><div class="card-body p-4 p-md-5">
    <p class="eyebrow">YOUR CREMA ACCOUNT</p><h1 class="h2">A warm welcome.</h1>
    <p class="text-secondary">Create your customer account.</p>
    <x-form-errors />
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <x-form-input name="name" label="Full name" autocomplete="name" maxlength="100" required autofocus />
        <x-form-input name="email" label="Email address" type="email" autocomplete="email" maxlength="254" required />
        <x-form-input name="phone" label="Phone number (optional)" type="tel" autocomplete="tel" maxlength="25" />
        <x-form-input name="password" label="Password" type="password" autocomplete="new-password" minlength="8" required help="Use at least 8 characters, including a letter and a number. Maximum 72 bytes." />
        <x-form-input name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />
        <button class="btn btn-primary w-100 mt-2" type="submit">Create account</button>
    </form>
    <p class="text-center mt-4 mb-0">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
</div></div>
@endsection
