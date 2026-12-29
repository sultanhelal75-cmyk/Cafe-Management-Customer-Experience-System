<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public static function accessMatrix(): array
    {
        return [
            ['admin', '/admin/dashboard', 200], ['admin', '/staff/dashboard', 200], ['admin', '/customer/dashboard', 403],
            ['staff', '/admin/dashboard', 403], ['staff', '/staff/dashboard', 200], ['staff', '/customer/dashboard', 403],
            ['customer', '/admin/dashboard', 403], ['customer', '/staff/dashboard', 403], ['customer', '/customer/dashboard', 200],
        ];
    }

    #[DataProvider('accessMatrix')]
    public function test_role_permissions(string $role, string $path, int $status): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get($path)->assertStatus($status);
    }

    public static function roles(): array
    {
        return [['admin'], ['staff'], ['customer']];
    }

    #[DataProvider('roles')]
    public function test_dashboard_redirects_to_own_role(string $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]))->get('/dashboard')->assertRedirect(route($role.'.dashboard'));
    }

    public function test_guests_cannot_open_protected_pages(): void
    {
        foreach (['/dashboard', '/admin/dashboard', '/staff/dashboard', '/customer/dashboard', '/profile'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_authenticated_users_are_redirected_away_from_login_and_register(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/login')->assertRedirect(route('dashboard'));
        $this->get('/register')->assertRedirect(route('dashboard'));
    }
}
