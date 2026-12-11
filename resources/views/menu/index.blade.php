@extends('layouts.app')
@section('title','Our menu')
@section('content')
<section class="hero rounded-4 p-4 p-md-5 mb-4"><p class="eyebrow">FRESHLY MADE. SLOWLY SAVOURED.</p><h1 class="brand-heading display-4">{{ $menu->name }}</h1><p class="lead mb-1">{{ $menu->tagline }}</p><p class="text-secondary mb-0">Explore our drinks and desserts. Prices are in BDT before VAT.</p></section>
<form class="row g-2 mb-4" method="GET" action="{{ route('menu') }}"><div class="col-md-6"><label class="visually-hidden" for="search">Search menu</label><input class="form-control" id="search" name="q" placeholder="Find your next favourite" maxlength="80" value="{{ request('q') }}"></div><div class="col-md-4"><label class="visually-hidden" for="category">Category</label><select class="form-select h-100" id="category" name="category"><option value="">All categories</option>@foreach($categories as $c)<option @selected(request('category')===$c)>{{ $c }}</option>@endforeach</select></div><div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Explore</button></div></form>
<div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><span class="small text-secondary">Availability refreshes every 5 seconds.</span><a href="{{ route('menu.qr') }}">Share our QR menu</a></div>
<div data-live-menu="{{ route('menu.live',request()->only('q','category')) }}">@include('menu._cards')</div>
@endsection
