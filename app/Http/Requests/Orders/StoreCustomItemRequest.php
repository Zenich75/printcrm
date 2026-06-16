<?php

declare(strict_types=1);

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomItemRequest extends FormRequest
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
            'format_id'          => ['required', 'exists:formats,id'],
            'paper_id'           => ['required', 'exists:papers,id'],
            'actual_quantity'    => ['required', 'integer', 'min:1'],
            'designer_id'        => ['nullable', 'exists:users,id'],
            'client_description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
