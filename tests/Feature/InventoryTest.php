<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\Supplier;
use App\Services\OrderService;
use Tests\CafeTestCase;

class InventoryTest extends CafeTestCase
{
    private function stock(string $name = 'Beans', string $quantity = '100.000'): InventoryItem
    {
        return InventoryItem::create(['name' => $name, 'unit' => 'g', 'item_type' => 'ingredient', 'quantity' => $quantity, 'reorder_level' => '5.000']);
    }

    public function test_inventory_creation_low_balance_and_admin_access(): void
    {
        $this->actingAs($this->staff('customer'))->get('/inventory')->assertForbidden();
        $this->actingAs($this->staff())->post('/inventory')->assertForbidden();
        $this->get('/recipes')->assertForbidden();
        $this->post('/suppliers')->assertForbidden();
        $this->actingAs($this->staff('admin'))->get('/inventory')->assertOk()->assertSee('Opening balance');
        $this->post('/inventory', ['name' => 'Cup', 'item_type' => 'supply', 'quantity' => 5, 'unit' => 'pieces', 'reorder_level' => 5])->assertSessionHasNoErrors();
        $item = InventoryItem::firstOrFail();
        $this->assertTrue($item->needsRestock());
        $this->assertSame('5.000', $item->movements->first()->balance);
        $this->get('/inventory?low=1')->assertSee('Cup');
        $this->patch(route('inventory.update', $item), ['name' => 'Cups', 'reorder_level' => 3, 'quantity' => 100])->assertSessionHasNoErrors();
        $this->assertSame('5.000', $item->fresh()->quantity);
        $this->get('/inventory?low=1')->assertDontSee('Cups');
    }

    public function test_delivery_and_waste_are_audited_and_overdraw_is_rejected(): void
    {
        $item = $this->stock();
        $this->actingAs($this->staff('admin'))->post('/suppliers', ['name' => 'Roaster', 'contact' => 'Dhaka'])->assertSessionHasNoErrors();
        $supplier = Supplier::firstOrFail();
        $this->patch(route('suppliers.update', $supplier), ['name' => 'Roaster', 'contact' => 'Gulshan'])->assertSessionHasNoErrors();
        $this->get('/suppliers')->assertOk()->assertSee('Gulshan');
        $this->actingAs($this->staff());
        $data = ['supplier_id' => $supplier->id, 'unit_cost' => '1.50', 'quantity' => '0.145', 'received_at' => '2026-12-10'];
        $this->post(route('inventory.receive', $item), $data)->assertSessionHasNoErrors();
        $this->assertSame('100.145', $item->fresh()->quantity);
        $waste = ['quantity' => '0.146', 'recorded_at' => '2026-12-10', 'reason' => 'Spilled'];
        $this->post(route('inventory.waste', $item), $waste)->assertSessionHasNoErrors();
        $this->assertSame('99.999', $item->fresh()->quantity);
        $this->post(route('inventory.waste', $item), ['quantity' => 100] + $waste)->assertSessionHasErrors('quantity');
        $this->post(route('inventory.waste', $item), ['quantity' => -5] + $waste)->assertSessionHasErrors('quantity');
        $this->post(route('inventory.receive', $item), ['received_at' => '2026-12-11'] + $data)->assertSessionHasErrors('received_at');
        $this->assertDatabaseCount('waste_records', 1);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->get(route('inventory.show', $item))->assertOk()->assertSee('Spilled')->assertSee('Roaster')->assertSee('99.999');
    }

    public function test_combo_component_recipe_and_addon_multipliers_use_checkout_snapshot_once(): void
    {
        $beans = $this->stock();
        $drink = $this->product();
        $dessert = $this->product(['category' => 'Desserts']);
        $combo = $this->combo($drink, $dessert);
        $extra = $this->extra();
        $drink->addOns()->attach($extra);
        $this->actingAs($this->staff('admin'));

        foreach ([[$drink, '8.125'], [$dessert, '1.250']] as [$item,$amount]) {
            $this->post('/recipes', ['menu_item_id' => $item->id, 'inventory_item_id' => $beans->id, 'quantity_per_unit' => $amount])->assertSessionHasNoErrors();
        }
        $this->post('/recipes/add-on', ['add_on_id' => $extra->id, 'inventory_item_id' => $beans->id, 'stock_quantity' => '2.500'])->assertSessionHasNoErrors();
        $this->get('/recipes')->assertOk()->assertSee('8.125')->assertSee('2.500');
        $staff = $this->staff();
        $order = app(OrderService::class)->create($this->payload($drink, ['items' => [
            ['menu_item_id' => $combo->id, 'quantity' => 2],
            ['menu_item_id' => $drink->id, 'quantity' => 3, 'addons' => [['add_on_id' => $extra->id, 'quantity' => 2]]],
        ]]), $staff);
        $this->delete(route('recipes.remove', $drink->recipeItems->first()))->assertSessionHasNoErrors();
        $this->post('/recipes/add-on', ['add_on_id' => $extra->id, 'inventory_item_id' => null])->assertSessionHasNoErrors();
        $this->assertNull($extra->fresh()->inventory_item_id);
        $order->recordPayment('mobile');
        $order->updateStatus('preparing');
        $order->updateStatus('ready');
        $this->assertSame('100.000', $beans->fresh()->quantity);
        $this->actingAs($staff)->patch(route('counter.orders.status', $order), ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('41.875', $beans->fresh()->quantity);
        $this->patch(route('counter.orders.status', $order), ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'user_id' => $staff->id, 'inventory_item_id' => $beans->id]);
        $this->get(route('inventory.show', $beans))->assertOk()->assertSee($order->number);
    }

    public function test_shortage_rolls_back_every_movement_and_stamp_and_allows_retry(): void
    {
        $first = $this->stock();
        $second = $this->stock('Milk', '0');
        $item = $this->product(['price' => '400']);

        foreach ([$first, $second] as $stock) {
            $item->recipeItems()->create(['inventory_item_id' => $stock->id, 'quantity_per_unit' => 2]);
        }
        $staff = $this->staff();
        $order = app(OrderService::class)->create($this->payload($item, ['customer_id' => $this->staff('customer')->id]), $staff);
        $order->recordPayment('card');
        $order->updateStatus('preparing');
        $order->updateStatus('ready');
        $this->actingAs($staff)->patch(route('counter.orders.status', $order), ['status' => 'completed'])->assertSessionHasErrors('quantity');
        $this->assertSame('ready', $order->fresh()->status);
        $this->assertSame('100.000', $first->fresh()->quantity);
        $this->assertDatabaseCount('loyalty_cards', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $supplier = Supplier::create(['name' => 'Supplier', 'contact' => 'Dhaka']);
        $this->post(route('inventory.receive', $second), ['supplier_id' => $supplier->id, 'quantity' => 2, 'unit_cost' => 1, 'received_at' => '2026-12-10'])->assertSessionHasNoErrors();
        $this->patch(route('counter.orders.status', $order), ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('0.000', $second->fresh()->quantity);
        $this->assertSame('98.000', $first->fresh()->quantity);
        $this->assertDatabaseCount('loyalty_cards', 1);
    }

    public function test_edit_replaces_stock_plan_and_cancel_does_not_consume(): void
    {
        $beans = $this->stock();
        $drink = $this->product();
        $drink->recipeItems()->create(['inventory_item_id' => $beans->id, 'quantity_per_unit' => 10]);
        $service = app(OrderService::class);
        $staff = $this->staff();
        $order = $service->create($this->payload($drink), $staff);
        $this->assertSame(10000, $order->stock_plan[$beans->id]);
        $order = $service->edit($order, $this->payload($this->product()), $staff);
        $this->assertSame([], $order->stock_plan);
        $order->updateStatus('cancelled');
        $this->assertSame('100.000', $beans->fresh()->quantity);
    }

    public function test_stock_demo_preserves_existing_records_and_links_original_menu(): void
    {
        $this->artisan('cafe:stock-demo')->assertFailed();
        $this->artisan('cafe:demo')->assertSuccessful();
        $this->artisan('cafe:stock-demo')->assertSuccessful();
        $this->artisan('cafe:stock-demo')->assertFailed();
        $this->assertDatabaseCount('inventory_items', 8);
        $this->assertDatabaseCount('stock_movements', 8);
        $this->assertDatabaseCount('suppliers', 1);
        $this->assertDatabaseHas('add_ons', ['name' => 'Extra espresso shot', 'stock_quantity' => 9]);
        $this->actingAs($this->staff('admin'))->get('/recipes')->assertOk()->assertSee('Coffee beans');
    }
}
