<?php

declare(strict_types=1);

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'manager'], true);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type'                => ['required', 'in:product,template_service'],
            'product_id'          => ['required_if:type,product', 'nullable', 'exists:products,id'],
            'template_service_id' => ['required_if:type,template_service', 'nullable', 'exists:template_services,id'],
            'quantity'            => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }
}
