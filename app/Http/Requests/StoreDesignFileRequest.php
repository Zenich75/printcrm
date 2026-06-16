<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\DesignFile;
use App\Models\OrderItem;
use Illuminate\Foundation\Http\FormRequest;

class StoreDesignFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = OrderItem::find($this->input('order_item_id'));

        if ($item === null) {
            return true; // let rules() handle missing/non-existent order_item_id
        }

        return $this->user()->can('upload', [DesignFile::class, $item]);
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'file'          => ['required', 'file', 'max:102400', 'mimes:pdf,ai,psd,png,jpg,jpeg,tiff,tif,zip'],
            'order_item_id' => ['required', 'exists:order_items,id'],
        ];
    }
}
