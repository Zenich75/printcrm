<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $productId = $this->route('product')?->id;

        return [
            'name'         => ['required', 'string', 'max:255'],
            'sku'          => ['nullable', 'string', 'max:100', "unique:products,sku,{$productId}"],
            'price'        => ['required', 'integer', 'min:0'],
            'fixed_markup' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
