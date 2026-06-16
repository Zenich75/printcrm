<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePaperRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name'            => ['required', 'string', 'max:255'],
            'weight_gsm'      => ['nullable', 'string', 'max:20'],
            'price_per_sheet' => ['required', 'integer', 'min:0'],
            'delivery_cost'   => ['required', 'integer', 'min:0'],
        ];
    }
}
