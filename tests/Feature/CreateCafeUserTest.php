<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CreateCafeUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_trusted_command_creates_admin_without_default_passwords(): void
    {
        Notification::fake();
        $this->artisan('cafe:create-user', ['--role' => 'admin'])
            ->expectsQuestion('Full name', 'Cafe Owner')
            ->expectsQuestion('Email address', 'OWNER@EXAMPLE.TEST')
            ->expectsQuestion('Password (8+ characters, including a letter and a number)', 'OwnerCoffee123!')
            ->expectsQuestion('Confirm password', 'OwnerCoffee123!')
            ->assertExitCode(0);
        $user = User::firstOrFail();
        $this->assertSame('admin', $user->role);
        $this->assertSame('owner@example.test', $user->email);
        $this->assertTrue(Hash::check('OwnerCoffee123!', $user->password));
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
