<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('digital_menus', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('tagline', 150)->default('Sip through the Crema');
            $t->timestamps();
        });
        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('digital_menu_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kind', 20)->default('regular');
            $t->string('name', 100);
            $t->string('category', 40);
            $t->text('description')->nullable();
            $t->decimal('price', 10, 2);
            $t->decimal('vat_rate', 5, 2)->default(0);
            $t->boolean('is_available')->default(true);
            $t->timestamps();
            $t->index(['category', 'is_available']);
        });
        Schema::create('combo_menu_item', function (Blueprint $t) {
            $t->foreignId('combo_id')->constrained('menu_items')->cascadeOnDelete();
            $t->foreignId('menu_item_id')->constrained()->restrictOnDelete();
            $t->primary(['combo_id', 'menu_item_id']);
        });
        Schema::create('add_ons', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->decimal('extra_price', 10, 2);
            $t->boolean('is_available')->default(true);
            $t->timestamps();
        });
        Schema::create('add_on_menu_item', function (Blueprint $t) {
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('add_on_id')->constrained()->cascadeOnDelete();
            $t->primary(['menu_item_id', 'add_on_id']);
        });
        Schema::create('menu_item_pairings', function (Blueprint $t) {
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('dessert_id')->constrained('menu_items')->cascadeOnDelete();
            $t->primary(['menu_item_id', 'dessert_id']);
        });
        Schema::create('promotions', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->string('name', 100);
            $t->decimal('discount_percent', 5, 2);
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->decimal('minimum_spend', 10, 2)->default(0);
            $t->boolean('is_enabled')->default(true);
            $t->string('code', 30)->nullable()->unique();
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('times_used')->default(0);
            $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->nullable()->unique();
            $t->uuid('submission_key')->unique();
            $t->string('tracking_token', 64)->unique();
            $t->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('customer_name', 100)->nullable();
            $t->string('customer_phone', 25)->nullable();
            $t->string('order_type', 15);
            $t->string('status', 20)->default('pending');
            $t->dateTime('pickup_at')->nullable();
            $t->string('payment_status', 15)->default('unpaid');
            $t->string('payment_method', 15)->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->decimal('tendered_amount', 12, 2)->nullable();
            $t->decimal('change_amount', 12, 2)->nullable();
            $t->foreignId('promotion_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('promotion_name', 100)->nullable();
            $t->string('coupon_code', 30)->nullable();
            $t->decimal('discount_percent', 5, 2)->default(0);
            foreach (['subtotal', 'discount_amount', 'vat_amount', 'total'] as $field) {
                $t->decimal($field, 12, 2)->default(0);
            }
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_item_id')->constrained()->restrictOnDelete();
            $t->string('name', 100);
            $t->unsignedInteger('quantity');
            $t->decimal('unit_price', 10, 2);
            $t->decimal('vat_rate', 5, 2);
            $t->string('note', 300)->nullable();
            $t->json('combo_contents')->nullable();
            foreach (['subtotal', 'discount_amount', 'vat_amount', 'line_total'] as $field) {
                $t->decimal($field, 12, 2);
            }
            $t->timestamps();
        });
        Schema::create('order_add_ons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('add_on_id')->constrained()->restrictOnDelete();
            $t->string('name', 80);
            $t->unsignedInteger('quantity');
            $t->decimal('unit_price', 10, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['order_add_ons', 'order_items', 'orders', 'promotions', 'menu_item_pairings', 'add_on_menu_item', 'add_ons', 'combo_menu_item', 'menu_items', 'digital_menus'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
