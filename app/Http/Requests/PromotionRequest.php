<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->code)) {
            $this->merge(['code' => Str::upper(trim($this->code))]);
        }
    }

    public function rules(): array
    {
        $p = $this->route('promotion');
        $coupon = $this->input('kind') === 'coupon';

        return ['kind' => ['required', Rule::in($p ? [$p->kind] : ['coupon', 'happy_hour'])], 'name' => ['required', 'string', 'max:100'],
            'discount_percent' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:100'], 'minimum_spend' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'], 'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'], 'is_enabled' => ['required', 'boolean'],
            'code' => [$coupon ? 'required' : 'prohibited', 'nullable', 'string', 'regex:/^[A-Z0-9_-]{3,30}$/', Rule::unique('promotions', 'code')->ignore($p?->id)],
            'usage_limit' => [$coupon ? 'required' : 'prohibited', 'nullable', 'integer', 'min:1', 'max:1000000'], 'times_used' => ['prohibited']];
    }
}
