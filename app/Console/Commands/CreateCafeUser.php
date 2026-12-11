<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CreateCafeUser extends Command
{
    protected $signature = 'cafe:create-user {--role= : admin or staff}';

    protected $description = 'Create a trusted admin or staff account interactively';

    public function handle(): int
    {
        $role = $this->option('role') ?: $this->choice('Account role', ['admin', 'staff'], 1);
        $name = $this->ask('Full name');
        $email = Str::lower(trim((string) $this->ask('Email address')));
        $password = $this->secret('Password (8+ characters, including a letter and a number)');
        $confirmation = $this->secret('Confirm password');
        $validator = Validator::make([
            'role' => $role, 'name' => $name, 'email' => $email,
            'password' => $password, 'password_confirmation' => $confirmation,
        ], [
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_STAFF])],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => PasswordRules::rules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = $role;
        $user->save();
        $user->sendEmailVerificationNotification();
        $this->info(ucfirst($role).' account created. Verify the email address after logging in.');

        return self::SUCCESS;
    }
}
