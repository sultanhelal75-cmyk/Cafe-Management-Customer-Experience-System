<?php

namespace App\Console\Commands;

use App\Models\AddOn;
use App\Models\Combo;
use App\Models\Coupon;
use App\Models\DigitalMenu;
use App\Models\HappyHour;
use App\Models\MenuItem;
use App\Models\Promotion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedCafeDemo extends Command
{
    protected $signature = 'cafe:demo';

    protected $description = 'Add illustrative cafe menu data to an empty catalog; never overwrite existing items';

    public function handle(): int
    {
        if (MenuItem::exists() || AddOn::exists() || Promotion::exists()) {
            $this->error('Catalog or promotions already exist. Demo seed stopped to preserve your work.');

            return self::FAILURE;
        }
        DB::transaction(function () {
            $menu = DigitalMenu::current();
            $rows = [];
            foreach ([['Americano', 'Hot Drinks', '180.00', 'A clean, balanced espresso classic.'], ['Cafe Latte', 'Hot Drinks', '250.00', 'Espresso softened with silky steamed milk.'], ['Iced Dark Mocha', 'Cold Drinks', '290.00', 'Dark chocolate, espresso and chilled milk.'], ['Strawberry Blush', 'Cold Drinks', '260.00', 'Real strawberries and fresh mint.'], ['Chocolate Brownie', 'Desserts', '140.00', 'A rich, fudgy favourite.'], ['Classic Cheesecake', 'Desserts', '310.00', 'Smooth, creamy and quietly indulgent.']] as [$name,$category,$price,$description]) {
                $rows[$name] = MenuItem::create(['digital_menu_id' => $menu->id, 'kind' => 'regular', 'name' => $name, 'category' => $category, 'description' => $description, 'price' => $price, 'vat_rate' => '5.00', 'is_available' => true]);
            }
            $shot = AddOn::create(['name' => 'Extra espresso shot', 'extra_price' => '60.00', 'is_available' => true]);
            $caramel = AddOn::create(['name' => 'Caramel syrup', 'extra_price' => '35.00', 'is_available' => true]);
            foreach (['Americano', 'Cafe Latte', 'Iced Dark Mocha'] as $name) {
                $rows[$name]->addOns()->sync([$shot->id, $caramel->id]);
                $rows[$name]->pairings()->sync([$rows['Chocolate Brownie']->id, $rows['Classic Cheesecake']->id]);
            }
            $combo = Combo::create(['digital_menu_id' => $menu->id, 'name' => 'Latte & Brownie Moment', 'category' => 'Combos', 'description' => 'Your coffee break, with a fudgy side.', 'price' => '360.00', 'vat_rate' => '5.00', 'is_available' => true]);
            $combo->components()->sync([$rows['Cafe Latte']->id, $rows['Chocolate Brownie']->id]);
            Coupon::create(['name' => 'Welcome 10', 'code' => 'WELCOME10', 'discount_percent' => '10.00', 'minimum_spend' => '300.00', 'usage_limit' => 100, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(30), 'is_enabled' => true]);
            HappyHour::create(['name' => 'Sample happy hour', 'discount_percent' => '15.00', 'minimum_spend' => '300.00', 'starts_at' => now()->startOfDay()->addHours(15), 'ends_at' => now()->startOfDay()->addHours(18), 'is_enabled' => false]);
        });
        $this->info('Demo menu created. Prices and 5% VAT are illustrative; replace them with your approved prices/rates. WELCOME10 is enabled; the sample happy hour is disabled.');

        return self::SUCCESS;
    }
}
