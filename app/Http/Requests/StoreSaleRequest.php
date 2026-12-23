<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->is_active
            && in_array($user->hak_akses, ['owner', 'karywan'], true);
    }

    public function rules(): array
    {
        return [
            'sales_date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.item_type' => ['required', 'in:goods,service'],
            'details.*.item_id' => ['required', 'integer', 'min:1'],
            'details.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'details.*.discount_amount' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
            ],
        ];
    }
}
