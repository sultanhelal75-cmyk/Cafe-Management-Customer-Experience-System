<?php

namespace App\Services;

use App\Models\AddOn;
use App\Models\Coupon;
use App\Models\HappyHour;
use App\Models\MenuItem;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

class PricingService
{
    public function quote(array $input, bool $lock = false): array
    {
        $ids = array_column($input['items'], 'menu_item_id');
        $query = MenuItem::with(['components', 'addOns'])->whereIn('id', $ids)->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        $items = $query->get()->keyBy('id');
        $componentIds = $items->flatMap(fn ($item) => $item->components->pluck('id'))->unique()->sort()->values();
        $components = MenuItem::whereIn('id', $componentIds)->orderBy('id');
        if ($lock) {
            $components->lockForUpdate();
        }$components = $components->get()->keyBy('id');
        $addonIds = collect($input['items'])->flatMap(fn ($line) => array_column($line['addons'] ?? [], 'add_on_id'))->unique()->sort();
        $addons = AddOn::whereIn('id', $addonIds)->orderBy('id');
        if ($lock) {
            $addons->lockForUpdate();
        }$addons = $addons->get()->keyBy('id');
        $lines = [];
        $subtotal = 0;

        foreach ($input['items'] as $index => $row) {
            $item = $items->get($row['menu_item_id']);
            if (! $item || ! $item->digital_menu_id || ! $item->is_available) {
                $this->invalid("items.$index.menu_item_id", 'This item is unavailable. Please refresh the menu.');
            }
            if ($item->kind === 'combo' && ($item->components->count() < 2 || $item->components->contains(fn ($part) => ! $components->get($part->id)?->is_available || $part->kind !== 'regular'))) {
                $this->invalid("items.$index.menu_item_id", 'A component of this combo is unavailable.');
            }
            $base = Money::minor($item->price);
            $extras = [];
            $seen = [];

            foreach ($row['addons'] ?? [] as $a) {
                $addon = $addons->get($a['add_on_id']);
                if (! $addon || ! $addon->is_available || ! $item->addOns->contains('id', $addon->id) || in_array($addon->id, $seen, true)) {
                    $this->invalid("items.$index.addons", 'An add-on is unavailable, duplicated, or not allowed for this item.');
                }
                $seen[] = $addon->id;
                $base += Money::minor($addon->extra_price) * $a['quantity'];
                $extras[] = ['add_on_id' => $addon->id, 'name' => $addon->name, 'quantity' => $a['quantity'], 'unit_price' => $addon->extra_price];
            }
            $amount = $base * $row['quantity'];
            $subtotal += $amount;
            $lines[] = ['category' => $item->category, 'menu_item_id' => $item->id, 'name' => $item->name, 'quantity' => $row['quantity'], 'unit_price' => $item->price, 'vat_rate' => $item->vat_rate, 'note' => $row['note'] ?? null, 'combo_contents' => $item->kind === 'combo' ? $item->components->pluck('name')->all() : null, 'addons' => $extras, 'minor' => $amount];
        }
        if ($subtotal > 100000000) {
            $this->invalid('items', 'An order cannot exceed BDT 1,000,000 before VAT.');
        }
        $promotion = null;
        $code = strtoupper(trim($input['coupon_code'] ?? ''));
        if ($code !== '') {
            $q = Coupon::where('code', $code);
            if ($lock) {
                $q->lockForUpdate();
            }$promotion = $q->first();
            if (! $promotion || ! $promotion->validate($subtotal)) {
                $this->invalid('coupon_code', 'This coupon is invalid, expired, exhausted, or below its minimum spend.');
            }
        } else {
            $q = HappyHour::where('is_enabled', true)->where('starts_at', '<=', now())->where('ends_at', '>', now())->orderBy('discount_percent', 'desc')->orderBy('id');
            if ($lock) {
                $q->lockForUpdate();
            }
            $promotion = $q->get()->first(fn ($p) => $subtotal >= Money::minor($p->minimum_spend));
        }
        $discount = $promotion ? $promotion->calculateDiscount($subtotal) : 0;
        // Allocate the order's discount exactly across lines before calculating VAT.
        $shares = [];
        $fractions = [];
        $allocated = 0;

        foreach ($lines as $i => $line) {
            $product = $line['minor'] * $discount;
            $shares[$i] = $subtotal ? intdiv($product, $subtotal) : 0;
            $fractions[$i] = $subtotal ? $product % $subtotal : 0;
            $allocated += $shares[$i];
        }
        arsort($fractions, SORT_NUMERIC);
        $remaining = $discount - $allocated;

        foreach (array_keys($fractions) as $i) {
            if ($remaining <= 0) {
                break;
            }$shares[$i]++;
            $remaining--;
        }
        $vat = 0;

        foreach ($lines as $i => &$line) {
            $tax = Money::percent($line['minor'] - $shares[$i], $line['vat_rate']);
            $vat += $tax;
            $line['subtotal'] = Money::decimal($line['minor']);
            $line['discount_amount'] = Money::decimal($shares[$i]);
            $line['vat_amount'] = Money::decimal($tax);
            $line['line_total'] = Money::decimal($line['minor'] - $shares[$i] + $tax);
            unset($line['minor']);
        }unset($line);

        return ['lines' => $lines, 'subtotal' => Money::decimal($subtotal), 'discount_amount' => Money::decimal($discount), 'vat_amount' => Money::decimal($vat), 'total' => Money::decimal($subtotal - $discount + $vat), 'promotion' => $promotion ? ['id' => $promotion->id, 'kind' => $promotion->kind, 'name' => $promotion->name, 'code' => $promotion->code, 'percent' => $promotion->discount_percent] : null];
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
