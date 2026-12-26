<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_cards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('stamps')->default(0);
            $t->boolean('fifth_reward_used')->default(false);
            $t->boolean('tenth_reward_used')->default(false);
            $t->timestamps();
        });

        Schema::create('receipts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $t->string('number')->unique();
            $t->dateTime('issued_at');
            $t->timestamps();
        });

        Schema::create('feedback', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->text('comment')->nullable();
            $t->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->string('item_type', 16);
            $t->string('unit', 20);
            $t->decimal('quantity', 15, 3)->default(0);
            $t->decimal('reorder_level', 15, 3);
            $t->timestamps();
        });
        Schema::create('recipe_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $t->decimal('quantity_per_unit', 12, 3);
            $t->unique(['menu_item_id', 'inventory_item_id']);
            $t->timestamps();
        });
        Schema::table('add_ons', function (Blueprint $t) {
            $t->foreignId('inventory_item_id')->nullable()->constrained()->restrictOnDelete();
            $t->decimal('stock_quantity', 12, 3)->default(0);
        });
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->string('contact', 160);
            $t->timestamps();
        });
        Schema::create('restock_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $t->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $t->decimal('quantity', 12, 3);
            $t->decimal('unit_cost', 12, 2);
            $t->date('received_at')->index();
            $t->timestamps();
        });
        Schema::create('waste_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $t->decimal('quantity', 12, 3);
            $t->string('reason');
            $t->date('recorded_at')->index();
            $t->timestamps();
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('restock_record_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('waste_record_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('kind', 16);
            $t->decimal('change', 15, 3);
            $t->decimal('balance', 15, 3);
            $t->date('date');
            $t->timestamps();
            $t->unique(['order_id', 'inventory_item_id']);
            $t->index(['inventory_item_id', 'date']);
        });
        Schema::create('daily_closings', function (Blueprint $t) {
            $t->id();
            $t->date('date')->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();

            foreach (['opening_cash', 'cash_sales', 'expected_cash', 'counted_cash', 'difference'] as $field) {
                $t->decimal($field, 16, 2);
            }
            $t->timestamps();
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('daily_closing_id')->nullable()->constrained()->restrictOnDelete();
            $t->unsignedTinyInteger('reward')->nullable();
            $t->boolean('stamp_earned')->default(false);
            $t->json('stock_plan')->nullable();
            $t->index(['paid_at', 'payment_status', 'status']);
        });
        Schema::table('order_items', function (Blueprint $t) {
            $t->string('category', 40)->nullable();
        });

        // The old order lines saved names and prices, but had no category snapshot.
        DB::table('order_items')->update(['category' => DB::table('menu_items')
            ->select('category')->whereColumn('menu_items.id', 'order_items.menu_item_id')]);
        DB::table('orders')->where('payment_status', 'paid')->whereNotNull('paid_at')
            ->select('id', 'number', 'paid_at')->chunkById(100, function ($orders) {
                DB::table('receipts')->insert($orders->map(fn ($o) => [
                    'order_id' => $o->id, 'number' => 'R-'.$o->number, 'issued_at' => $o->paid_at,
                    'created_at' => now(), 'updated_at' => now(),
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('category'));
        Schema::table('orders', function (Blueprint $t) {
            $t->dropIndex(['paid_at', 'payment_status', 'status']);
            $t->dropConstrainedForeignId('daily_closing_id');
            $t->dropColumn(['reward', 'stamp_earned', 'stock_plan']);
        });
        Schema::table('add_ons', function (Blueprint $t) {
            $t->dropConstrainedForeignId('inventory_item_id');
            $t->dropColumn('stock_quantity');
        });

        foreach (['daily_closings', 'stock_movements', 'waste_records', 'restock_records', 'suppliers', 'recipe_items', 'inventory_items', 'feedback', 'receipts', 'loyalty_cards'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
