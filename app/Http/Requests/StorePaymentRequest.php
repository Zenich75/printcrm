<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'order_id'          => ['required', 'integer', 'exists:orders,id'],
            'amount'            => ['required', 'integer', 'min:1'],
            'payer_description' => ['nullable', 'string', 'max:500'],
            'transaction_date'  => ['required', 'date'],
        ];
    }
}
