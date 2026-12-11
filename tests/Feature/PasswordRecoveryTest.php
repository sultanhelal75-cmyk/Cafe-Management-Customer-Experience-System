<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_and_response_does_not_reveal_account_existence(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $knownMessage = session('status');
        Notification::assertSentTo($user, ResetPassword::class);
        $this->post('/forgot-password', ['email' => 'unknown@example.test'])->assertSessionHas('status', $knownMessage);
        $this->assertDatabaseCount('password_reset_tokens', 1);
    }

    public function test_valid_token_resets_password_and_cannot_be_reused(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'NewCoffee123!', 'password_confirmation' => 'NewCoffee123!'];
        $this->post('/reset-password', $data)->assertRedirect(route('login'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewCoffee123!', $user->fresh()->password));
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_invalid_and_expired_tokens_cannot_reset_password(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $data = ['token' => 'invalid', 'email' => $user->email, 'password' => 'NewCoffee123!', 'password_confirmation' => 'NewCoffee123!'];
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $data['token'] = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('Coffee123!', $user->fresh()->password));
    }

    public function test_reset_removes_database_sessions_for_that_user_only(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $other = User::factory()->create();
        foreach (['target' => $user, 'other' => $other] as $id => $account) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $account->id, 'payload' => '', 'last_activity' => time()]);
        }
        $this->post('/reset-password', [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'NewCoffee123!', 'password_confirmation' => 'NewCoffee123!',
        ])->assertRedirect(route('login'));
        $this->assertDatabaseMissing('sessions', ['id' => 'target']);
        $this->assertDatabaseHas('sessions', ['id' => 'other']);
    }

    public function test_malformed_reset_form_email_is_rejected_without_a_server_error(): void
    {
        $this->get('/reset-password/example?email[]=invalid')->assertRedirect()->assertSessionHasErrors('email');
    }
}
