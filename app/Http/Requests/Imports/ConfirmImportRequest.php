<?php

namespace App\Http\Requests\Imports;

class ConfirmImportRequest extends ImportMappingRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'date' => ['required', 'integer', 'min:0', 'max:100'],
            'description' => ['required', 'integer', 'min:0', 'max:100'],
            'selected' => ['required', 'array', 'min:1', 'max:1000'],
            'selected.*' => ['integer', 'min:0', 'distinct'],
            'wallet' => ['required', 'string', 'max:50'],
        ]);
    }

    public function messages(): array
    {
        return ['selected.required' => 'Pilih minimal satu transaksi untuk diimpor.'];
    }
}
