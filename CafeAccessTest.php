<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CafeTestCase;

class CafeAccessTest extends CafeTestCase
{
    public static function restricted(): array
    {
        return [['customer', '/admin/menu'], ['customer', '/admin/promotions'], ['customer', '/admin/addons'], ['customer', '/counter/orders'], ['customer', '/counter/availability'], ['staff', '/admin/menu'], ['staff', '/admin/promotions'], ['staff', '/admin/addons'], ['admin', '/preorders/create'], ['staff', '/preorders/create']];
    }

    #[DataProvider('restricted')]
    public function test_wrong_role_cannot_open_workspaces(string $role, string $path): void
    {
        $this->actingAs($this->staff($role))->get($path)->assertForbidden();
    }

    public function test_guests_and_unverified_users_cannot_order(): void
    {
        $item = $this->product();
        $data = $this->payload($item);
        $this->post('/counter/orders', $data)->assertRedirect(route('login'));
        $user = $this->staff();
        $user->email_verified_at = null;
        $user->save();
        $this->actingAs($user)->post('/counter/orders', $data)->assertRedirect(route('verification.notice'));
    }

    public function test_staff_cannot_change_price_or_promotion_by_posting_directly(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff())->patch('/admin/menu/'.$item->id, ['price' => '0.01'])->assertForbidden();
        $this->post('/admin/promotions', [])->assertForbidden();
        $this->assertSame('100.00', $item->fresh()->price);
    }

    public function test_public_menu_escapes_product_names_and_notes(): void
    {
        $this->product(['name' => '<script>alert(1)</script>']);
        $this->get('/menu')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }
}
