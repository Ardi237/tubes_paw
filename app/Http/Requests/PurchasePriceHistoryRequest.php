<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchasePriceHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active
            && $this->user()?->hak_akses === 'owner';
    }

    public function rules(): array
    {
        return [
            'product_id' => ['nullable', 'integer', Rule::exists('goods', 'product_id')],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'supplier_id')],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'product_id' => isset($validated['product_id']) ? (int) $validated['product_id'] : null,
            'supplier_id' => isset($validated['supplier_id']) ? (int) $validated['supplier_id'] : null,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
        ];
    }
}
