<?php

namespace Tests;

use App\Models\AddOn;
use App\Models\Combo;
use App\Models\Coupon;
use App\Models\DigitalMenu;
use App\Models\HappyHour;
use App\Models\MenuItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

abstract class CafeTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-10 12:00:00', 'Asia/Dhaka'));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    protected function staff(string $role = 'staff'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    protected function product(array $data = []): MenuItem
    {
        return MenuItem::create(array_merge(['digital_menu_id' => DigitalMenu::current()->id, 'kind' => 'regular', 'name' => 'Coffee '.Str::random(5), 'category' => 'Hot Drinks', 'price' => '100.00', 'vat_rate' => '5.00', 'is_available' => true], $data));
    }

    protected function extra(array $data = []): AddOn
    {
        return AddOn::create(array_merge(['name' => 'Extra shot', 'extra_price' => '20.00', 'is_available' => true], $data));
    }

    protected function combo(MenuItem $a, MenuItem $b): Combo
    {
        $c = Combo::create(['digital_menu_id' => DigitalMenu::current()->id, 'name' => 'Coffee and dessert', 'category' => 'Combos', 'price' => '250.00', 'vat_rate' => '5.00', 'is_available' => true]);
        $c->components()->sync([$a->id, $b->id]);

        return $c;
    }

    protected function coupon(array $data = []): Coupon
    {
        return Coupon::create(array_merge(['name' => 'Ten off', 'code' => 'SAVE10', 'discount_percent' => '10.00', 'minimum_spend' => '0.00', 'usage_limit' => 10, 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(), 'is_enabled' => true], $data));
    }

    protected function happy(array $data = []): HappyHour
    {
        return HappyHour::create(array_merge(['name' => 'Happy hour', 'discount_percent' => '15.00', 'minimum_spend' => '0.00', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(), 'is_enabled' => true], $data));
    }

    protected function payload(MenuItem $item, array $changes = []): array
    {
        return array_replace(['submission_key' => (string) Str::uuid(), 'order_type' => 'counter', 'items' => [['menu_item_id' => $item->id, 'quantity' => 1, 'addons' => []]]], $changes);
    }
}
