<?php

namespace App\Http\Requests;

use App\Models\TransactionCategory;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFinanceCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active === true && $this->user()?->hak_akses === 'owner';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'transaction_categories_code' => strtoupper(trim((string) $this->input('transaction_categories_code'))),
        ]);
    }

    public function rules(): array
    {
        /** @var TransactionCategory $category */
        $category = $this->route('transactionCategory');

        return [
            'transaction_type_id' => [
                'required',
                'integer',
                Rule::exists('transaction_type', 'transaction_type_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'transaction_categories_code' => [
                'required',
                'string',
                'max:20',
                'alpha_dash',
                Rule::unique('transaction_categories', 'transaction_categories_code')
                    ->ignore($category->transaction_categories_id, 'transaction_categories_id'),
            ],
            'transaction_categories_name' => ['required', 'string', 'max:100'],
        ];
    }
}
