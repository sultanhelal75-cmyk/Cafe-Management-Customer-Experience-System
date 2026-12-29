<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected $errorBag = 'profile';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique('users')->ignore($this->user()->id)],
            'phone' => ['nullable', 'string', 'max:25', 'regex:/^\+?[0-9 ()-]{7,25}$/'],
            'current_password' => [Rule::requiredIf($this->email !== $this->user()->email), 'nullable', 'current_password'],
            'role' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'password' => ['prohibited'],
        ];
    }
}
