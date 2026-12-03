<?php

namespace App\Http\Requests\Transactions;

class UpdateTransactionRequest extends StoreTransactionRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('transaction'));
    }

    /**
     * Form web mengirim semua kolom; API PUT boleh mengirim sebagian kolom saja.
     */
    public function rules(): array
    {
        return collect(parent::rules())
            ->map(fn (array $rules) => array_merge(['sometimes'], $rules))
            ->all();
    }
}
