<div class="row g-4">
@forelse($items as $item)
<div class="col-md-6 col-xl-4"><article class="card h-100 {{ $item->effectiveAvailable()?'':'menu-sold-out' }}"><div class="card-body p-4 d-flex flex-column">
<div class="d-flex justify-content-between gap-3 mb-3"><span class="eyebrow mb-0">{{ $item->category }}</span><span class="badge {{ $item->effectiveAvailable()?'text-bg-success':'text-bg-secondary' }}">{{ $item->effectiveAvailable()?'Available':'Sold out' }}</span></div>
<h2 class="h4 brand-heading">{{ $item->name }}</h2><p class="text-secondary">{{ $item->description }}</p>
@if($item->kind==='combo')<p class="small">Includes: {{ $item->components->pluck('name')->join(' + ') }}</p>@endif
<div class="mt-auto"><p class="mb-3"><strong class="fs-5">BDT {{ $item->price }}</strong><span class="small text-secondary"> + {{ $item->vat_rate }}% VAT</span></p><a class="btn btn-outline-primary" href="{{ route('menu.item',$item) }}">View details</a></div>
</div></article></div>
@empty<div class="col"><div class="card p-5 text-center"><h2 class="h4">A fresh menu is on its way.</h2><p class="mb-0 text-secondary">No items match this selection. Try another category.</p></div></div>@endforelse
</div>
