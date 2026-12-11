<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function registration(array $changes = []): array
    {
        return array_replace([
            'name' => 'Crema Customer', 'email' => 'customer@example.test', 'phone' => '01712345678',
            'password' => 'Coffee123!', 'password_confirmation' => 'Coffee123!',
        ], $changes);
    }

    public static function publicPages(): array
    {
        return [['/'], ['/login'], ['/register'], ['/forgot-password'], ['/reset-password/example?email=customer@example.test']];
    }

    #[DataProvider('publicPages')]
    public function test_public_pages_render(string $path): void
    {
        $this->get($path)->assertOk()->assertSee('Crema');
    }

    public function test_customer_registration_hashes_password_and_sends_verification(): void
    {
        Notification::fake();
        $this->post('/register', $this->registration(['email' => 'CUSTOMER@EXAMPLE.TEST']))
            ->assertSessionHasNoErrors()->assertRedirect(route('verification.notice'));
        $user = User::firstOrFail();
        $this->assertSame('customer', $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('customer@example.test', $user->email);
        $this->assertTrue(Hash::check('Coffee123!', $user->password));
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public static function invalidRegistrations(): array
    {
        return [
            'role injection' => [['role' => 'admin'], 'role'],
            'verification injection' => [['email_verified_at' => '2026-11-11'], 'email_verified_at'],
            'missing name' => [['name' => ''], 'name'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'invalid phone' => [['phone' => 'abcdefgh'], 'phone'],
            'weak password' => [['password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'], 'password'],
            'short password' => [['password' => 'abc12', 'password_confirmation' => 'abc12'], 'password'],
            'mismatch' => [['password_confirmation' => 'Other1234'], 'password'],
            'bcrypt byte limit' => [['password' => str_repeat('é', 36).'A1', 'password_confirmation' => str_repeat('é', 36).'A1'], 'password'],
        ];
    }

    #[DataProvider('invalidRegistrations')]
    public function test_invalid_registration_is_rejected(array $changes, string $field): void
    {
        Notification::fake();
        $this->post('/register', $this->registration($changes))->assertSessionHasErrors($field);
        $this->assertDatabaseCount('users', 0);
        Notification::assertNothingSent();
    }

    public function test_duplicate_email_is_case_insensitive(): void
    {
        User::factory()->create(['email' => 'customer@example.test']);
        $this->post('/register', $this->registration(['email' => 'CUSTOMER@EXAMPLE.TEST']))->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_correct_credentials_log_in_and_remember_me_sets_cookie(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'Coffee123!', 'remember' => '1'])
            ->assertRedirect(route('dashboard'))->assertSessionHasNoErrors()
            ->assertCookie(auth()->guard()->getRecallerName());
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_does_not_log_in(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'Wrong123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_five_failed_attempts_block_even_a_correct_password_temporarily(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'Wrong123!'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'Coffee123!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/login', ['email' => $user->email, 'password' => 'Coffee123!'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_is_post_only_and_protected_pages_require_login_afterwards(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/logout')->assertStatus(405);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_unverified_account_cannot_open_a_dashboard(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get('/customer/dashboard')->assertRedirect(route('verification.notice'));
        $this->get('/email/verify')->assertOk();
        $this->get('/profile')->assertOk();
    }

    public function test_signed_email_link_verifies_the_logged_in_account(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);
        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_invalid_or_expired_verification_signatures_are_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs($user)->get($url)->assertForbidden();
        $this->get('/email/verify/'.$user->id.'/'.sha1($user->email))->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_account_cannot_verify_a_different_users_email(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), ['id' => $other->id, 'hash' => sha1($other->email)]);
        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertNull($other->fresh()->email_verified_at);
    }

    public function test_verification_email_can_be_resent(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->post('/email/verification-notification')->assertSessionHas('status');
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_csrf_token_is_required_outside_the_test_bypass(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $this->post('/register', $this->registration())->assertStatus(419);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_regenerates_the_session_id(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $this->withSession(['example' => 'value']);
        $oldSessionId = session()->getId();
        $this->post('/login', ['email' => $user->email, 'password' => 'Coffee123!'])
            ->assertRedirect(route('dashboard'));
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_verification_resend_is_rate_limited(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user);
        for ($i = 0; $i < 3; $i++) {
            $this->post('/email/verification-notification')->assertRedirect();
        }
        $this->post('/email/verification-notification')->assertStatus(429);
    }
}
