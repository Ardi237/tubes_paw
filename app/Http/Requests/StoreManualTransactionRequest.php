<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active === true && $this->user()?->hak_akses === 'owner';
    }

    public function rules(): array
    {
        return [
            'transaction_type_id' => [
                'required',
                'integer',
                Rule::exists('transaction_type', 'transaction_type_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'transaction_categories_id' => [
                'required',
                'integer',
                Rule::exists('transaction_categories', 'transaction_categories_id')
                    ->where(fn (Builder $query) => $query
                        ->where('is_active', true)
                        ->where('is_system', false)),
            ],
            'account_id' => [
                'required',
                'integer',
                Rule::exists('account', 'account_id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'transaction_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
