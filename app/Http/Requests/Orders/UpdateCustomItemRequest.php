<?php

declare(strict_types=1);

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCustomItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'name'               => ['nullable', 'string', 'max:255'],
            'format_id'          => ['nullable', 'exists:formats,id'],
            'paper_id'           => ['nullable', 'exists:papers,id'],
            'actual_quantity'    => ['nullable', 'integer', 'min:1'],
            'designer_id'        => ['nullable', 'exists:users,id'],
            'client_description' => ['nullable', 'string', 'max:1000'],
            'price_override'     => ['nullable', 'integer', 'min:0'],
        ];
    }
}
