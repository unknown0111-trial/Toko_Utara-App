<?php

namespace Modules\Sale\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StorePosSaleRequest extends FormRequest
{
    public function rules()
    {
        return [
    'customer_id' => ['required', 'integer', 'exists:customers,id'],
    'tax_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
    'discount_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
    'shipping_amount' => ['required', 'numeric', 'min:0'],
    'total_amount' => ['required', 'numeric', 'min:0'],
    'paid_amount' => ['required', 'numeric', 'min:0'],
    'payment_method' => ['required', 'string', 'max:100'],
    'note' => ['nullable', 'string', 'max:1000'],
];
    }

    public function authorize()
    {
        return Gate::allows('create_pos_sales');
    }
}