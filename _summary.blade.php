<section class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Item</th><th>Qty</th><th>Base unit price</th><th>VAT rate</th><th>Line total incl. VAT</th></tr></thead>
            <tbody>
                @foreach($order->items as $line)
                    <tr>
                        <td>
                            <strong>{{ $line->name }}</strong>
                            @if($line->combo_contents)
                                <small class="d-block">Includes {{ implode(' + ',$line->combo_contents) }}</small>
                            @endif
                            @foreach($line->addOns as $a)
                                <small class="d-block">{{ $a->name }} × {{ $a->quantity }} per item · BDT {{ $a->unit_price }} each</small>
                            @endforeach
                            @if($order->reward && $line->discount_amount>0)
                                <small class="d-block fw-bold">Reward · {{ \App\Models\LoyaltyCard::REWARDS[$order->reward] }} × 1</small>
                            @endif
                            @if($line->note)
                                <small class="d-block text-secondary text-break">Note · {{ $line->note }}</small>
                            @endif
                        </td>
                        <td>{{ $line->quantity }}</td>
                        <td>{{ $line->unit_price }}</td>
                        <td>{{ $line->vat_rate }}%</td>
                        <td>{{ $line->line_total }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-7">Subtotal before VAT</dt><dd class="col-5 text-end">BDT {{ $order->subtotal }}</dd>
            <dt class="col-7">Discount{{ $order->reward?' · Loyalty reward':'' }}{{ $order->promotion_name?' · '.$order->promotion_name:'' }}</dt>
            <dd class="col-5 text-end">BDT {{ $order->discount_amount }}</dd>
            <dt class="col-7">VAT after discount</dt><dd class="col-5 text-end">BDT {{ $order->vat_amount }}</dd>
            <dt class="col-7 fs-5">Total</dt><dd class="col-5 text-end fs-5 fw-bold">BDT {{ $order->total }}</dd>
        </dl>
    </div>
</section>
