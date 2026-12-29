<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Welcome') | Crema & Co.</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cafe.css') }}">
    <script defer src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script defer src="{{ asset('js/cafe.js') }}"></script>
</head>
<body>
<a class="visually-hidden-focusable skip-link" href="#main-content">Skip to content</a>
<nav class="navbar navbar-expand-md bg-white border-bottom" aria-label="Main navigation">
    <div class="container py-2">
        <a class="navbar-brand brand" href="{{ route('home') }}">Crema & Co.<span class="brand-subtitle">COFFEE & GOOD COMPANY</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navigation" aria-controls="navigation" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="navigation">
            <ul class="navbar-nav ms-auto align-items-md-center gap-md-2">
                <li class="nav-item"><a class="nav-link" href="{{ route('home') }}">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('menu') }}">Menu</a></li>
                @auth
                    @if(auth()->user()->role==='customer')<li class="nav-item"><a class="nav-link" href="{{ route('orders.mine') }}">My orders</a></li>@else<li class="nav-item"><a class="nav-link" href="{{ route('counter.orders.index') }}">Counter</a></li><li class="nav-item"><a class="nav-link" href="{{ route('counter.availability') }}">Availability</a></li>@endif
                    <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('profile.edit') }}">My profile</a></li>
                    <li class="nav-item">
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-primary my-2 my-md-0" type="submit">Log out</button></form>
                    </li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Log in</a></li>
                    <li class="nav-item"><a class="btn btn-primary my-2 my-md-0" href="{{ route('register') }}">Create account</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>
<main class="container py-5" id="main-content">
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>
<footer class="container py-4 border-top text-secondary small d-flex flex-wrap gap-2 justify-content-between">
    <span>&copy; {{ date('Y') }} Crema & Co.</span><span>Sip through the Crema</span>
</footer>
</body>
</html>
