<section class="mt-5">
    <p class="eyebrow">CAFE OPERATIONS</p>
    <div class="row g-3">
        @foreach (['inventory'=>'Stock balances, deliveries and waste','suppliers'=>'Supplier directory','feedback.index'=>'Customer reviews','closings'=>'Daily cash closing'] as $link => $label)
            <div class="col-sm-6 col-xl-3"><a class="card p-3 h-100 fw-semibold" href="{{ route($link) }}">{{ $label }}</a></div>
        @endforeach
        @if(auth()->user()->role==='admin')
            <div class="col-sm-6"><a class="card p-3 h-100 fw-semibold" href="{{ route('recipes') }}">Recipes and add-on stock</a></div>
            <div class="col-sm-6"><a class="card p-3 h-100 fw-semibold" href="{{ route('reports') }}">Sales, products and categories</a></div>
        @endif
    </div>
</section>
