@extends('layouts.app')
@section('title','Customer reviews')
@section('content')
<p class="eyebrow">CUSTOMER EXPERIENCE</p>
<h1>Customer reviews</h1>
@forelse($reviews as $review)
    <article class="card p-4 my-3">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <h2 class="h5">{{ $review->rating }} / 5 · {{ $review->user?->name??'Former customer' }}</h2>
            <a href="{{ route('counter.orders.show',$review->order) }}">{{ $review->order->number }}</a>
        </div>
        <p class="text-break">{{ $review->comment??'Rating only' }}</p>
        <small class="text-secondary">{{ $review->created_at->format('d M Y, H:i') }}</small>
    </article>
@empty
    <p>No reviews yet. Customers can rate completed orders from My orders.</p>
@endforelse
{{ $reviews->links() }}
@endsection
