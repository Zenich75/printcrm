<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomServicePriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'format_id' => ['required', 'exists:formats,id'],
            'side'      => ['nullable', 'in:long,short'],
            'price'     => ['required', 'integer', 'min:0'],
        ];
    }
}
