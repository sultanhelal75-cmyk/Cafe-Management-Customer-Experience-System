@if($order->payment_status==='paid')
    <a class="btn btn-primary mt-3" href="{{ route('receipt',$order) }}">View digital receipt</a>
@endif
@if($order->customer_id)
    <section class="card mt-4 p-4">
        <h2 class="h5">Loyalty card · {{ $order->customer?->loyaltyCard?->stamps??0 }} / 10</h2>
        @if($order->stamp_earned)<p>One stamp earned for this order.</p>@endif
        @if($order->canRedeem())
            @foreach($order->items as $line)
                @if($line->rewardType() && $order->customer?->loyaltyCard?->available($line->rewardType()))
                    <form class="mb-2" method="POST" action="{{ route('reward',$order) }}">
                        @csrf
                        <input name="line_id" type="hidden" value="{{ $line->id }}">
                        <button class="btn btn-outline-primary">Redeem {{ $line->rewardType() }} stamps for one {{ $line->name }}</button>
                        <div class="form-text">{{ $line->rewardType()===5?'Includes ice cream.':'Add-ons are charged separately.' }} One free base item before VAT.</div>
                    </form>
                @endif
            @endforeach
        @elseif($order->promotion_id && $order->status==='pending')
            <p>Rewards cannot be combined with other promotions.</p>
        @endif
        @if(!$staff)<a href="{{ route('loyalty') }}">See my stamp card</a>@endif
    </section>
    @if(!$staff && $order->status==='completed')
        <section class="card mt-4 p-4">
            @if($order->feedback)
                <h2 class="h5">Your rating · {{ $order->feedback->rating }}/5</h2>
                <p class="text-break mb-0">{{ $order->feedback->comment }}</p>
            @else
                <h2 class="h5">How was your order?</h2>
                <form method="POST" action="{{ route('feedback.submit',$order) }}">
                    @csrf
                    <label for="rating" class="form-label">Rating out of 5</label>
                    <select class="form-select mb-3" id="rating" name="rating" required>
                        <option value="">Select a rating</option>
                        @foreach([5,4,3,2,1] as $score)<option @selected(old('rating')==$score)>{{ $score }}</option>@endforeach
                    </select>
                    <label for="comment" class="form-label">Comment (optional)</label>
                    <textarea class="form-control mb-3" id="comment" name="comment" maxlength="1000">{{ old('comment') }}</textarea>
                    <button class="btn btn-primary">Submit feedback</button>
                </form>
            @endif
        </section>
    @endif
@endif
