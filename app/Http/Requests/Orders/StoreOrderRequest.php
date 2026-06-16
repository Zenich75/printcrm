<?php

declare(strict_types=1);

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'manager'], true);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'client_id'     => ['nullable', 'exists:clients,id'],
            'manager_id'    => ['nullable', 'exists:users,id'],
            'deadline'      => ['nullable', 'date', 'after_or_equal:today'],
            'delivery_type' => ['nullable', 'in:pickup,nova_poshta,courier'],
        ];
    }
}
