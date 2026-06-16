<?php

declare(strict_types=1);

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'manager'], true);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'quantity'       => ['nullable', 'integer', 'min:1', 'max:100000'],
            'price_override' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
