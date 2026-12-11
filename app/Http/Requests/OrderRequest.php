<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $customer = $this->user()->role === 'customer';

        return [
            'submission_key' => ['required', 'uuid'], 'order_type' => ['required', Rule::in($customer ? ['pickup'] : ['counter', 'pickup'])],
            'pickup_at' => ['required_if:order_type,pickup', 'nullable', 'date_format:Y-m-d\TH:i'],
            'customer_id' => [$customer ? 'prohibited' : 'nullable', 'integer', Rule::exists('users', 'id')->where('role', 'customer')],
            'customer_name' => [$customer ? 'prohibited' : 'nullable', 'string', 'max:100'], 'customer_phone' => [$customer ? 'prohibited' : 'nullable', 'string', 'max:25', 'regex:/^\+?[0-9 ()-]{7,25}$/'],
            'coupon_code' => ['nullable', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1', 'max:30'], 'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'], 'items.*.note' => ['nullable', 'string', 'max:300'],
            'items.*.addons' => ['sometimes', 'array', 'max:10'], 'items.*.addons.*.add_on_id' => ['required', 'integer', 'exists:add_ons,id'],
            'items.*.addons.*.quantity' => ['required', 'integer', 'min:1', 'max:5'],
            'total' => ['prohibited'], 'status' => ['prohibited'], 'payment_status' => ['prohibited'], 'created_by' => ['prohibited'],
        ];
    }
}
