<?php

declare(strict_types=1);

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'manager'], true);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'client_id'           => ['nullable', 'exists:clients,id'],
            'manager_id'          => ['nullable', 'exists:users,id'],
            'deadline'            => ['nullable', 'date'],
            'delivery_type'       => ['nullable', 'in:pickup,nova_poshta,courier'],
            'ttn'                 => ['nullable', 'string', 'max:100'],
            'client_description'  => ['nullable', 'string'],
            'internal_notes'      => ['nullable', 'string'],
            'total_override'      => ['nullable', 'integer', 'min:0'],
        ];
    }
}
