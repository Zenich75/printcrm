<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCustomServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name'                   => ['required', 'string', 'max:255'],
            'pricing_model'          => ['required', 'in:per_size,two_sided,sra3_sheet,per_unit'],
            'is_default'             => ['required', 'boolean'],
            'include_in_description' => ['required', 'boolean'],
        ];
    }
}
