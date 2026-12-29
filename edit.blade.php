@extends('layouts.app')
@section('title', 'My profile')
@section('content')
<p class="eyebrow">YOUR ACCOUNT</p><h1 class="mb-4">My profile</h1>
<div class="row g-4 align-items-start">
    <div class="col-lg-7"><section class="card"><div class="card-body p-4">
        <h2 class="h4">Personal details</h2><p class="text-secondary">Keep your details up to date.</p>
        <x-form-errors bag="profile" />
        <form method="POST" action="{{ route('profile.update') }}">
            @csrf @method('PATCH')
            <x-form-input name="name" label="Full name" :value="$user->name" bag="profile" autocomplete="name" maxlength="100" required />
            <x-form-input name="email" label="Email address" type="email" :value="$user->email" bag="profile" autocomplete="email" maxlength="254" required />
            <x-form-input name="phone" label="Phone number (optional)" type="tel" :value="$user->phone" bag="profile" autocomplete="tel" maxlength="25" />
            <x-form-input name="current_password" id="profile_current_password" label="Current password" type="password" bag="profile" autocomplete="current-password" help="Required only when changing your email. A new email must be verified." />
            <button class="btn btn-primary" type="submit">Save profile</button>
        </form>
    </div></section></div>
    <div class="col-lg-5"><section class="card"><div class="card-body p-4">
        <h2 class="h4">Change password</h2><p class="text-secondary">You will need to log in again after changing it.</p>
        <x-form-errors bag="password" />
        <form method="POST" action="{{ route('password.update') }}">
            @csrf @method('PUT')
            <x-form-input name="current_password" id="password_current_password" label="Current password" type="password" bag="password" autocomplete="current-password" required />
            <x-form-input name="password" label="New password" type="password" bag="password" autocomplete="new-password" minlength="8" required help="At least 8 characters, including a letter and a number. Maximum 72 bytes." />
            <x-form-input name="password_confirmation" label="Confirm new password" type="password" bag="password" autocomplete="new-password" required />
            <button class="btn btn-outline-primary" type="submit">Change password</button>
        </form>
    </div></section></div>
</div>
@endsection
