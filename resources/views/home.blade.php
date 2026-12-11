@extends('layouts.app')
@section('title', 'Welcome')
@section('content')
<section class="hero p-4 p-md-5 rounded-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <p class="eyebrow">WELCOME TO CREMA & CO.</p>
            <h1 class="display-4 brand-heading">Good coffee.<br>A little time for you.</h1>
            <p class="lead text-secondary mt-3 mb-4">Make yourself at home. Your Crema & Co. account starts here.</p>
            <div class="d-flex gap-3 flex-wrap"><a class="btn btn-primary btn-lg" href="{{ route('menu') }}">Explore our menu</a>
                @auth
                    <a class="btn btn-primary btn-lg" href="{{ route('dashboard') }}">My dashboard</a>
                    <a class="btn btn-outline-primary btn-lg" href="{{ route('profile.edit') }}">My profile</a>
                @else
                    <a class="btn btn-primary btn-lg" href="{{ route('register') }}">Join us</a>
                    <a class="btn btn-outline-primary btn-lg" href="{{ route('login') }}">Log in</a>
                @endauth
            </div>
        </div>
        <div class="col-lg-4"><div class="brand-panel rounded-4 p-5 text-center"><p class="h1 brand-heading mb-3">Crema<br>& Co.</p><p class="mb-0">Sip through the Crema</p></div></div>
    </div>
</section>
@endsection
