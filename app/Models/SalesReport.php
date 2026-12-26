<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;

class SalesReport
{
    public function __construct(public string $fromDate, public string $toDate) {}

    private function sales(): Builder
    {
        return Order::where('orders.payment_status', 'paid')->where('orders.status', 'completed')
            ->where('orders.paid_at', '>=', $this->fromDate.' 00:00:00')
            ->where('orders.paid_at', '<', date('Y-m-d', strtotime($this->toDate.' +1 day')).' 00:00:00');
    }

    private function summary(): Builder
    {
        return $this->sales()->selectRaw('COUNT(*) as tickets,
            COALESCE(SUM(ROUND(subtotal*100)),0) as gross,
            COALESCE(SUM(ROUND(discount_amount*100)),0) as discounts,
            COALESCE(SUM(ROUND(vat_amount*100)),0) as vat,
            COALESCE(SUM(ROUND(total*100)),0) as collected');
    }

    public function calculateRevenue(): array
    {
        $total = $this->summary()->first();

        return ['Orders' => $total->tickets, 'Before discounts' => Money::decimal($total->gross),
            'Discounts' => Money::decimal($total->discounts), 'Net revenue' => Money::decimal($total->gross - $total->discounts),
            'VAT' => Money::decimal($total->vat), 'Collected' => Money::decimal($total->collected)];
    }

    public function byMethod()
    {
        return $this->summary()->addSelect('payment_method')->groupBy('payment_method')->orderBy('payment_method')->get();
    }

    public function byDay()
    {
        return $this->summary()->selectRaw('DATE(paid_at) AS sale_date')->groupByRaw('DATE(paid_at)')->orderByDesc('sale_date')->simplePaginate(14, ['*'], 'days')->withQueryString();
    }

    private function lines(): Builder
    {
        return $this->sales()->join('order_items as line', 'line.order_id', '=', 'orders.id')
            ->selectRaw('SUM(line.quantity) AS units, SUM(ROUND(line.subtotal*100)-ROUND(line.discount_amount*100)) AS revenue')
            ->orderByDesc('units')->orderByDesc('revenue')->orderBy('label');
    }

    public function rankProducts()
    {
        return $this->lines()->selectRaw('MAX(line.name) AS label')->groupBy('line.menu_item_id')
            ->simplePaginate(10, ['*'], 'products')->withQueryString();
    }

    public function rankCategories()
    {
        return $this->lines()->selectRaw('line.category AS label')->groupBy('line.category')->get();
    }
}
