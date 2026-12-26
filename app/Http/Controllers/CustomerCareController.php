<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use App\Models\LoyaltyCard;
use App\Models\Order;
use Illuminate\Http\Request;

class CustomerCareController extends Controller
{
    public function loyalty(Request $request)
    {
        $user = $request->user();

        return view('care.loyalty', [
            'card' => $user->loyaltyCard ?? new LoyaltyCard(['stamps' => 0]),
            'activity' => Order::where('customer_id', $user->id)->where('status', '!=', 'cancelled')
                ->where(fn ($q) => $q->where('stamp_earned', true)->orWhereNotNull('reward'))
                ->latest('id')->simplePaginate(10),
        ]);
    }

    public function redeem(Request $request, Order $order)
    {
        $data = $request->validate(['line_id' => ['required', 'integer']]);
        LoyaltyCard::redeemReward($order, $request->user(), $data['line_id']);

        return back()->with('status', 'Reward applied. Check the new total before paying.');
    }

    public function receipt(Request $request, Order $order)
    {
        abort_if($request->user()->role === 'customer' && $order->customer_id !== $request->user()->id, 404);

        return $this->printable($order);
    }

    public function walkInReceipt(string $token)
    {
        return $this->printable(Order::whereNull('customer_id')->where('tracking_token', $token)->firstOrFail());
    }

    private function printable(Order $order)
    {
        abort_unless($order->payment_status === 'paid' && $order->receipt, 404);

        return response()->view('care.receipt', ['order' => $order->load('items.addOns')])
            ->header('Cache-Control', 'private, no-store');
    }

    public function submit(Request $request, Order $order)
    {
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:1000']]);
        Feedback::submit($order, $request->user(), $data);

        return back()->with('status', 'Thank you for reviewing your order.');
    }

    public function reviews()
    {
        return view('care.feedback', ['reviews' => Feedback::with('order', 'user')->latest('id')->paginate(15)]);
    }
}
