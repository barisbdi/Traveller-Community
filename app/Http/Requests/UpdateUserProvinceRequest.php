<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserProvinceRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'is_visited' => ['sometimes', 'required', 'boolean'],
            'is_starred' => ['sometimes', 'required', 'boolean'],
            // null: ilin özel rengini kaldır, varsayılan renge dön.
            'color' => ['sometimes', 'nullable', 'string', 'hex_color', 'size:7'],
            'visited_at' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            // İşaret kaldırılırken üyenin oradaki tavsiyelerinin silinmesine onayı
            'delete_advice' => ['sometimes', 'boolean'],
        ];
    }
}
