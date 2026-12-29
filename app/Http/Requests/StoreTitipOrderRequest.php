<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTitipOrderRequest extends FormRequest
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
            'payment_timing' => ['nullable', 'in:now,later'],
            'whatsapp_number' => ['required', 'string', 'max:30'],
            'job_note' => ['nullable', 'string', 'max:1000'],
            'pickup_due_at' => ['nullable', 'date', 'after_or_equal:today'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.item_type' => ['required', 'in:service'],
            'details.*.item_id' => ['required', 'integer', 'min:1'],
            'details.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'details.*.discount_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
        ];
    }
}
