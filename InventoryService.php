<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\User;
use App\Support\Quantity;

class InventoryService
{
    // Freeze requirements at checkout. Quantities are integer thousandths.
    public function plan(Order $order): array
    {
        $plan = [];
        $lines = $order->items()->with(['menuItem.recipeItems', 'menuItem.components.recipeItems', 'addOns.addOn'])->get();

        foreach ($lines as $line) {
            $item = $line->menuItem;
            $parts = $item->kind === 'combo' ? $item->components : [$item];

            foreach ($parts as $part) {
                foreach ($part->recipeItems as $recipe) {
                    $id = $recipe->inventory_item_id;
                    $plan[$id] = ($plan[$id] ?? 0) + Quantity::milli($recipe->quantity_per_unit) * $line->quantity;
                }
            }

            foreach ($line->addOns as $extra) {
                $id = $extra->addOn->inventory_item_id;
                if ($id) {
                    $plan[$id] = ($plan[$id] ?? 0) + Quantity::milli($extra->addOn->stock_quantity) * $extra->quantity * $line->quantity;
                }
            }
        }

        return $plan;
    }

    // Called with a locked order, within the transition from ready to completed.
    public function fulfill(Order $order, ?User $actor): void
    {
        $plan = $order->stock_plan ?? $this->plan($order);
        ksort($plan, SORT_NUMERIC);

        foreach ($plan as $id => $quantity) {
            $item = InventoryItem::lockForUpdate()->findOrFail($id);
            $item->deductStock($quantity, $actor, ['kind' => 'sale', 'order_id' => $order->id, 'date' => today()->toDateString()]);
        }
        $order->stock_plan = $plan;
    }
}
