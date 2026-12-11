@extends('layouts.app')
@section('title', 'Verify email')
@section('content')
<div class="auth-card card mx-auto"><div class="card-body p-4 p-md-5">
    <p class="eyebrow">ONE MORE STEP</p><h1 class="h2">Check your inbox.</h1>
    <p>We sent a verification link to <strong>{{ auth()->user()->email }}</strong>.</p>
    <p class="text-secondary">Open the link in the browser where you are logged in. If you cannot find it, check your spam folder or request another link.</p>
    <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn btn-primary w-100" type="submit">Resend verification link</button></form>
    <p class="mt-4 mb-0">Wrong email? <a href="{{ route('profile.edit') }}">Update your profile</a>.</p>
</div></div>
@endsection
