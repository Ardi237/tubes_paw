<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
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
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'search' => ['nullable', 'string', 'max:100'],
            'source_type' => ['nullable', Rule::in(['SALE', 'PURCHASE', 'ADJUSTMENT'])],
            'account_id' => ['nullable', 'integer', Rule::exists('account', 'account_id')],
            'transaction_type_id' => ['nullable', 'integer', Rule::exists('transaction_type', 'transaction_type_id')],
            'transaction_categories_id' => ['nullable', 'integer', Rule::exists('transaction_categories', 'transaction_categories_id')],
        ];
    }

    public function filters(): array
    {
        $validated = $this->validated();
        $search = trim((string) ($validated['search'] ?? ''));

        return [
            'start_date' => $validated['start_date'] ?? now()->startOfMonth()->toDateString(),
            'end_date' => $validated['end_date'] ?? now()->toDateString(),
            'search' => $search !== '' ? $search : null,
            'source_type' => $validated['source_type'] ?? null,
            'account_id' => isset($validated['account_id']) ? (int) $validated['account_id'] : null,
            'transaction_type_id' => isset($validated['transaction_type_id']) ? (int) $validated['transaction_type_id'] : null,
            'transaction_categories_id' => isset($validated['transaction_categories_id'])
                ? (int) $validated['transaction_categories_id']
                : null,
        ];
    }
}
