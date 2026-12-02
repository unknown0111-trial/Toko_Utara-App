<?php

namespace Modules\Sale\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreSaleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'reference' => ['nullable', 'string', 'max:255'],
            'tax_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'discount_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'shipping_amount' => ['required', 'numeric', 'min:0'],
            // Diterima untuk kompatibilitas form, tetapi total dihitung ulang di server.
            'total_amount' => ['required', 'numeric', 'min:0'],
            // Untuk metode Cash, nilai ini adalah uang yang diterima, termasuk kelebihan untuk kembalian.
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:Pending,Shipped,Completed'],
            'payment_method' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function authorize(): bool
    {
        return Gate::allows('create_sales');
    }
}
