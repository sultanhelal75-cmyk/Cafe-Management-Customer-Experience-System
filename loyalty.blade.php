@extends('layouts.app')
@section('title','Loyalty card')
@section('content')
<section class="hero p-4 rounded-4">
    <p class="eyebrow">CREMA & CO. / REWARDS</p>
    <h1 class="brand-heading">Your stamp card</h1>
    <p>Earn one stamp for each completed order with a paid total of BDT 300 or more.</p>
    <div class="stamp-grid my-4" aria-label="{{ $card->stamps }} of 10 stamps">
        @for($i=1;$i<=10;$i++)
            <span class="stamp {{ $i<=$card->stamps?'earned':'' }}">{{ $i }}</span>
        @endfor
    </div>
    <h2 class="h5">{{ $card->stamps }} of 10 stamps</h2>
    @foreach(\App\Models\LoyaltyCard::REWARDS as $n=>$reward)
        <p class="mb-1">{{ $n }} stamps · {{ $reward }} &mdash; <strong>{{ $card->available($n)?'Available':($card->stamps<$n?'Locked':'Used') }}</strong></p>
    @endforeach
</section>
<div class="row g-4 mt-1">
    <section class="col-lg-5">
        <h2 class="h4">Using a reward</h2>
        <p>Add a brownie or a regular hot or cold drink to a new order. Open the unpaid order while it is pending and select the reward. The brownie comes with ice cream. Drink add-ons cost extra.</p>
        <p>Use one reward per order without a coupon or happy hour offer. A full card restarts on your next qualifying purchase once both rewards are used and paid for.</p>
        <a class="btn btn-primary" href="{{ route('orders.create') }}">Schedule pickup</a>
        <a class="btn btn-outline-primary" href="{{ route('orders.mine') }}">My orders</a>
    </section>
    <section class="col-lg-7">
        <h2 class="h4">Card activity</h2>
        <ul class="list-group mb-3">
            @forelse($activity as $entry)
                <li class="list-group-item d-flex justify-content-between flex-wrap gap-2">
                    <a href="{{ route('orders.show',$entry) }}">{{ $entry->number }}</a>
                    <span>{{ $entry->stamp_earned?'+1 stamp':'' }} {{ \App\Models\LoyaltyCard::REWARDS[$entry->reward]??'' }}</span>
                </li>
            @empty
                <li class="list-group-item">Your first stamp will appear here.</li>
            @endforelse
        </ul>
        {{ $activity->links() }}
    </section>
</div>
@endsection
