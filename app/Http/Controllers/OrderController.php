<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['status' => ['nullable', Rule::in(Order::STATUSES)]]);
        $orders = Order::with('items')->when($r->query('status'), fn ($q, $s) => $q->where('status', $s))->latest()->paginate(25)->withQueryString();

        return view('orders.index', ['orders' => $orders, 'staff' => true]);
    }

    public function mine(Request $r)
    {
        return view('orders.index', ['orders' => Order::where('customer_id', $r->user()->id)->latest()->paginate(25), 'staff' => false]);
    }

    public function create(Request $r)
    {
        return $this->form($r, new Order);
    }

    public function edit(Request $r, Order $order)
    {
        abort_unless($order->status === 'pending' && $order->payment_status === 'unpaid', 409);

        return $this->form($r, $order->load('items.addOns'));
    }

    private function form(Request $r, Order $order)
    {
        $catalog = MenuItem::with(['components', 'addOns'])->whereNotNull('digital_menu_id')->orderBy('name')->get()->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'price' => $p->price, 'vat_rate' => $p->vat_rate, 'available' => $p->effectiveAvailable(), 'addons' => $p->addOns->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'price' => $a->extra_price, 'available' => $a->is_available])->all()])->all();
        $staff = $r->user()->role !== 'customer';
        $lines = $order->exists ? $order->items->map(fn ($line) => ['menu_item_id' => $line->menu_item_id, 'quantity' => $line->quantity, 'note' => $line->note, 'addons' => $line->addOns->map(fn ($a) => ['add_on_id' => $a->add_on_id, 'quantity' => $a->quantity])->all()])->all() : [['menu_item_id' => $r->integer('item') ?: null, 'quantity' => 1, 'note' => '', 'addons' => []]];

        return view('orders.form', ['order' => $order, 'catalog' => $catalog, 'initialLines' => $lines, 'staff' => $staff, 'submissionKey' => $order->submission_key ?? (string) Str::uuid(), 'customers' => $staff ? User::where('role', 'customer')->orderBy('name')->get(['id', 'name', 'email']) : collect()]);
    }

    public function quote(OrderRequest $r, PricingService $pricing)
    {
        return response()->json($pricing->quote($r->validated()));
    }

    public function store(OrderRequest $r, OrderService $service)
    {
        $order = $service->create($r->validated(), $r->user());

        return redirect()->route($r->user()->role === 'customer' ? 'orders.show' : 'counter.orders.show', $order)->with('status', 'Order placed. Save the tracking link below.');
    }

    public function update(OrderRequest $r, Order $order, OrderService $service)
    {
        $service->edit($order, $r->validated(), $r->user());

        return redirect()->route('counter.orders.show', $order)->with('status', 'Order updated using current menu prices and promotions.');
    }

    public function show(Request $r, Order $order)
    {
        if ($r->user()->role === 'customer') {
            abort_unless($order->customer_id === $r->user()->id, 404);
        }

        return view('orders.show', ['order' => $order->load('items.addOns'), 'staff' => $r->user()->role !== 'customer']);
    }

    public function status(Request $r, Order $order)
    {
        $data = $r->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);
        $order->updateStatus($data['status'], $r->user());

        return back()->with('status', 'Order status updated.');
    }

    public function cancel(Request $r, Order $order)
    {
        $order->updateStatus('cancelled', $r->user());

        return back()->with('status', 'Pre-order cancelled.');
    }

    public function payment(Request $r, Order $order)
    {
        $data = $r->validate(['payment_method' => ['required', Rule::in(['cash', 'card', 'mobile'])], 'tendered_amount' => ['required_if:payment_method,cash', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100000000']]);
        $order->recordPayment($data['payment_method'], $data['tendered_amount'] ?? null);

        return back()->with('status', 'Payment recorded. No external payment gateway is connected.');
    }

    public function track(string $token)
    {
        $order = Order::where('tracking_token', $token)->firstOrFail();

        return view('orders.track', ['order' => $order->load('items.addOns')]);
    }

    public function live(string $token)
    {
        $o = Order::where('tracking_token', $token)->firstOrFail();

        return response()->json(['number' => $o->number, 'status' => $o->status, 'payment_status' => $o->payment_status, 'updated_at' => $o->updated_at->format('d M H:i')]);
    }
}
