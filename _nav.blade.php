<p class="eyebrow">STOCKROOM</p>
<nav class="d-flex gap-3 flex-wrap mb-4" aria-label="Stockroom">
    <a href="{{ route('inventory') }}">All inventory</a>
    <a href="{{ route('inventory',['low'=>1]) }}">Low stock</a>
    <a href="{{ route('suppliers') }}">Suppliers</a>
    @if(auth()->user()->role==='admin')<a href="{{ route('recipes') }}">Recipes &amp; add-ons</a>@endif
</nav>
<x-form-errors />
