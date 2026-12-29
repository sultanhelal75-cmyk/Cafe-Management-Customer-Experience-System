<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_can_be_updated_without_changing_email_or_verification(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee($user->email);
        $this->patch('/profile', ['name' => 'Updated Name', 'email' => $user->email, 'phone' => '+880 1712-345678'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Updated Name', $user->fresh()->name);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_email_change_requires_current_password_and_new_verification(): void
    {
        Notification::fake();
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => 'new@example.test'])
            ->assertSessionHasErrors('current_password', null, 'profile');
        $this->assertNotSame('new@example.test', $user->fresh()->email);
        $this->patch('/profile', ['name' => $user->name, 'email' => 'NEW@EXAMPLE.TEST', 'current_password' => 'Coffee123!'])
            ->assertRedirect(route('verification.notice'));
        $this->assertSame('new@example.test', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_duplicate_email_and_role_injection_are_rejected(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => $other->email, 'role' => 'admin'])
            ->assertSessionHasErrors(['email', 'role'], null, 'profile');
        $this->assertSame('customer', $user->fresh()->role);
    }

    public function test_changing_password_requires_current_password(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $this->actingAs($user)->put('/password', [
            'current_password' => 'Wrong123!', 'password' => 'NewCoffee123!', 'password_confirmation' => 'NewCoffee123!',
        ])->assertSessionHasErrors('current_password', null, 'password');
        $this->assertTrue(Hash::check('Coffee123!', $user->fresh()->password));
    }

    public function test_password_change_rotates_remember_token_and_logs_out(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $oldToken = $user->remember_token;
        $this->actingAs($user)->put('/password', [
            'current_password' => 'Coffee123!', 'password' => 'NewCoffee123!', 'password_confirmation' => 'NewCoffee123!',
        ])->assertRedirect(route('login'))->assertSessionHasNoErrors();
        $this->assertGuest();
        $this->assertTrue(Hash::check('NewCoffee123!', $user->fresh()->password));
        $this->assertNotSame($oldToken, $user->fresh()->remember_token);
        $this->post('/login', ['email' => $user->email, 'password' => 'Coffee123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_password_hash_change_invalidates_an_old_session(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $oldHash = $user->password;
        $user->password = 'NewCoffee123!';
        $user->save();
        $this->actingAs($user)->withSession(['password_hash_web' => $oldHash])->get('/profile')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_content_is_html_escaped(): void
    {
        $user = User::factory()->create(['name' => '<script>alert(1)</script>']);
        $this->actingAs($user)->get('/customer/dashboard')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }
}
