@extends('layouts.app')
@section('title', 'Reset password')
@section('content')
<div class="auth-card card mx-auto"><div class="card-body p-4 p-md-5">
    <h1 class="h2">Choose a new password.</h1>
    <p class="text-secondary">Use a password you haven't used elsewhere.</p>
    <x-form-errors />
    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form-input name="email" label="Email address" type="email" :value="$email" autocomplete="email" maxlength="254" required />
        <x-form-input name="password" label="New password" type="password" autocomplete="new-password" minlength="8" required help="At least 8 characters, including a letter and a number. Maximum 72 bytes." />
        <x-form-input name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
        <button class="btn btn-primary w-100" type="submit">Reset password</button>
    </form>
    <p class="text-center mt-4 mb-0"><a href="{{ route('password.request') }}">Request another link</a></p>
</div></div>
@endsection
