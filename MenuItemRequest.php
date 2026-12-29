<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $item = $this->route('menuItem');
        $kind = $this->input('kind', 'regular');

        return ['kind' => ['required', Rule::in($item ? [$item->kind] : ['regular', 'combo'])],
            'name' => ['required', 'string', 'max:100'], 'category' => ['required', Rule::in($kind === 'combo' ? ['Combos'] : ['Hot Drinks', 'Cold Drinks', 'Desserts'])],
            'description' => ['nullable', 'string', 'max:1000'], 'price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:10000'],
            'vat_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'], 'is_available' => ['required', 'boolean'],
            'component_ids' => [$kind === 'combo' ? 'required' : 'prohibited', 'array', 'min:2', 'max:8'],
            'component_ids.*' => ['integer', 'distinct', Rule::exists('menu_items', 'id')->where('kind', 'regular')],
            'addon_ids' => [$kind === 'combo' ? 'prohibited' : 'sometimes', 'array', 'max:20'], 'addon_ids.*' => ['integer', 'distinct', 'exists:add_ons,id'],
            'pairing_ids' => ['sometimes', 'array', 'max:8'], 'pairing_ids.*' => ['integer', 'distinct', Rule::exists('menu_items', 'id')->where('category', 'Desserts')],
        ];
    }
}
