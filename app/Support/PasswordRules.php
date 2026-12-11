<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rules\Password;

class PasswordRules
{
    public static function rules(): array
    {
        return [
            'required', 'string', 'confirmed',
            Password::min(8)->letters()->numbers(),
            function (string $attribute, mixed $value, Closure $fail): void {
                // Bcrypt's limit is measured in bytes, including Unicode passwords.
                if (is_string($value) && strlen($value) > 72) {
                    $fail('The password must not exceed 72 bytes.');
                }
            },
        ];
    }
}
