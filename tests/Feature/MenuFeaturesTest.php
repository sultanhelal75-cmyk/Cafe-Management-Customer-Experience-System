<?php

namespace Tests\Feature;

use App\Models\Combo;
use App\Models\MenuItem;
use App\Services\QrCode;
use Tests\CafeTestCase;

class MenuFeaturesTest extends CafeTestCase
{
    public function test_public_menu_details_filters_and_brand(): void
    {
        $coffee = $this->product(['name' => 'Crema Latte']);
        $dessert = $this->product(['name' => 'Brownie', 'category' => 'Desserts']);
        $coffee->pairings()->attach($dessert);
        $this->get('/menu')->assertOk()->assertSee('Crema &amp; Co.', false)->assertSee('Crema Latte')->assertSee('Brownie');
        $this->get('/menu?category=Desserts')->assertSee('Brownie')->assertDontSee('Crema Latte');
        $this->get('/menu?q=Latte')->assertSee('Crema Latte')->assertDontSee('Brownie');
        $this->get('/menu/items/'.$coffee->id)->assertOk()->assertSee('Brownie')->assertSee('Schedule a pickup');
    }

    public function test_staff_can_toggle_availability_and_live_menu_updates(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff())->patch('/counter/availability/'.$item->id, ['is_available' => 0])->assertRedirect();
        $this->assertFalse($item->fresh()->is_available);
        $this->get('/menu/live')->assertOk()->assertJsonStructure(['html', 'checked_at'])->assertSee('Sold out');
        $this->get('/menu/items/'.$item->id)->assertSee('Currently sold out');
    }

    public function test_component_unavailability_also_disables_combo(): void
    {
        $a = $this->product();
        $b = $this->product(['category' => 'Desserts']);
        $c = $this->combo($a, $b);
        $this->assertTrue($c->fresh()->effectiveAvailable());
        $b->setAvailability(false);
        $this->assertFalse($c->fresh()->effectiveAvailable());
        $this->get('/menu/items/'.$c->id)->assertSee('Currently sold out');
        $b->setAvailability(true);
        $this->assertTrue($c->fresh()->effectiveAvailable());
    }

    public function test_admin_can_create_item_with_pricing_addons_and_pairings(): void
    {
        $addon = $this->extra();
        $dessert = $this->product(['category' => 'Desserts']);
        $this->actingAs($this->staff('admin'))->post('/admin/menu', ['kind' => 'regular', 'name' => 'New Latte', 'category' => 'Hot Drinks', 'price' => '255.50', 'vat_rate' => '7.50', 'is_available' => 1, 'addon_ids' => [$addon->id], 'pairing_ids' => [$dessert->id]])->assertRedirect(route('admin.menu.index'))->assertSessionHasNoErrors();
        $item = MenuItem::where('name', 'New Latte')->firstOrFail();
        $this->assertSame('255.50', $item->price);
        $this->assertSame('7.50', $item->vat_rate);
        $this->assertCount(1, $item->addOns);
        $this->assertCount(1, $item->suggestPairing());
    }

    public function test_negative_prices_and_overprecision_are_rejected(): void
    {
        $this->actingAs($this->staff('admin'));
        foreach (['-1', '5.555'] as $price) {
            $this->post('/admin/menu', ['kind' => 'regular', 'name' => 'Bad price', 'category' => 'Hot Drinks', 'price' => $price, 'vat_rate' => 5, 'is_available' => 1])->assertSessionHasErrors('price');
        }
        $this->assertDatabaseMissing('menu_items', ['name' => 'Bad price']);
    }

    public function test_combo_requires_two_distinct_ordinary_items(): void
    {
        $a = $this->product();
        $b = $this->product();
        $c = $this->combo($a, $b);
        $this->actingAs($this->staff('admin'));
        $base = ['kind' => 'combo', 'name' => 'Bad combo', 'category' => 'Combos', 'price' => '250', 'vat_rate' => '5', 'is_available' => 1];
        $this->post('/admin/menu', $base + ['component_ids' => [$a->id]])->assertSessionHasErrors('component_ids');
        $this->post('/admin/menu', $base + ['component_ids' => [$a->id, $a->id]])->assertSessionHasErrors();
        $this->post('/admin/menu', $base + ['component_ids' => [$a->id, $c->id]])->assertSessionHasErrors();
        $this->post('/admin/menu', array_replace($base, ['name' => 'Valid combo', 'component_ids' => [$a->id, $b->id]]))->assertRedirect(route('admin.menu.index'))->assertSessionHasNoErrors();
        $this->assertInstanceOf(MenuItem::class, Combo::where('name', 'Valid combo')->firstOrFail());
    }

    public function test_brand_update_changes_public_menu_and_qr_text(): void
    {
        $this->actingAs($this->staff('admin'))->patch('/admin/menu/settings', ['name' => 'Crema & Friends', 'tagline' => 'Freshly brewed'])->assertSessionHasNoErrors();
        $this->get('/menu')->assertSee('Freshly brewed');
        $this->get('/menu/qr.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertSee('Crema &amp; Friends', false);
    }

    public function test_qr_matrix_has_correct_size_quiet_zone_and_finders(): void
    {
        $q = new QrCode;
        $m = $q->matrix('http://127.0.0.1:8000/menu');
        $this->assertCount(37, $m);
        $this->assertCount(37, $m[0]);
        $this->assertTrue($m[0][0]);
        $this->assertTrue($m[3][3]);
        $this->assertFalse($m[1][1]);
        $this->assertStringContainsString('viewBox="0 0 450 525"', $q->svg('https://crema.test/menu', 'Crema & Co.'));
        $this->get('/menu/qr')->assertOk();
    }

    public function test_qr_rejects_overlong_urls(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new QrCode)->matrix(str_repeat('a', 107));
    }

    public function test_unused_features_are_not_exposed_as_completed_routes(): void
    {
        foreach (['/inventory', '/loyalty', '/reports', '/suppliers'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_demo_seed_does_not_overwrite_existing_catalog(): void
    {
        $this->artisan('cafe:demo')->assertExitCode(0);
        $count = MenuItem::count();
        $this->artisan('cafe:demo')->assertExitCode(1);
        $this->assertSame($count, MenuItem::count());
    }

    public function test_unpublished_item_cannot_be_viewed(): void
    {
        $item = $this->product(['digital_menu_id' => null]);
        $this->get('/menu/items/'.$item->id)->assertNotFound();
    }

    public function test_unlisted_dessert_is_not_suggested_as_a_pairing(): void
    {
        $coffee = $this->product();
        $dessert = $this->product(['category' => 'Desserts', 'digital_menu_id' => null]);
        $coffee->pairings()->attach($dessert);
        $this->assertCount(0, $coffee->suggestPairing());
    }

    public function test_qr_endpoint_returns_validation_error_for_overlong_menu_url(): void
    {
        config(['app.url' => 'https://'.str_repeat('a', 110).'.test']);
        $this->get('/menu/qr.svg')->assertUnprocessable();
    }
}
