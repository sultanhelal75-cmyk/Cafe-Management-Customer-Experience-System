@extends('layouts.app')
@section('title',$item->name)
@section('content')
<a href="{{ route('menu') }}">Back to menu</a><section class="card mt-4"><div class="card-body p-4 p-md-5"><p class="eyebrow">{{ $item->category }}</p><h1 class="brand-heading">{{ $item->name }}</h1><p class="lead text-secondary">{{ $item->description }}</p><p class="fs-4">BDT {{ $item->price }} <small class="text-secondary fs-6">+ {{ $item->vat_rate }}% VAT</small></p>
@if($item->kind==='combo')<h2 class="h5">In this combo</h2><ul>@foreach($item->components as $component)<li>{{ $component->name }}</li>@endforeach</ul>@endif
@if($item->addOns->isNotEmpty())<h2 class="h5 mt-4">Make it yours</h2><ul>@foreach($item->addOns as $a)<li>{{ $a->name }} — BDT {{ $a->extra_price }} {{ $a->is_available?'':'(currently unavailable)' }}</li>@endforeach</ul>@endif
@if($item->effectiveAvailable())<a class="btn btn-primary mt-3" href="{{ route('orders.create',['item'=>$item->id]) }}">Schedule a pickup</a>@else<p class="badge text-bg-secondary">Currently sold out</p>@endif
</div></section>
@if($pairings->isNotEmpty())<h2 class="brand-heading mt-5">A little something on the side</h2><div class="row g-3">@foreach($pairings as $p)<div class="col-md-4"><a class="card p-4 text-decoration-none" href="{{ route('menu.item',$p) }}"><strong>{{ $p->name }}</strong><span>BDT {{ $p->price }} + {{ $p->vat_rate }}% VAT</span></a></div>@endforeach</div>@endif
@endsection
