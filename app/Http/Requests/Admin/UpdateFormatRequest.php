<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFormatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name'                 => ['required', 'string', 'max:100'],
            'width_mm'             => ['required', 'integer', 'min:1'],
            'height_mm'            => ['required', 'integer', 'min:1'],
            'units_per_sra3_sheet' => ['required', 'integer', 'min:1'],
        ];
    }
}
