<?php

namespace App\Http\Requests\Imports;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pemetaan kolom CSV (dipakai untuk pratinjau GET dan konfirmasi POST).
 */
class ImportMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Transaction::class);
    }

    protected function prepareForValidation(): void
    {
        foreach (['amount', 'debit', 'credit', 'type'] as $key) {
            if ($this->input($key) === '') {
                $this->merge([$key => null]);
            }
        }
    }

    public function rules(): array
    {
        $column = ['nullable', 'integer', 'min:0', 'max:100'];

        return [
            'date' => ['required_with:description', ...$column],
            'description' => ['required_with:date', ...$column],
            // Nominal wajib hanya bila pemetaan dikirim dan tidak memakai debet/kredit terpisah.
            'amount' => [...$column, Rule::requiredIf(fn () => $this->filled('date') && ! $this->filled('debit') && ! $this->filled('credit'))],
            'debit' => [...$column, 'required_with:credit'],
            'credit' => [...$column, 'required_with:debit'],
            'type' => $column,
            'positive_as' => ['nullable', Rule::in(['income', 'expense'])],
        ];
    }

    public function attributes(): array
    {
        return ['date' => 'kolom tanggal', 'description' => 'kolom keterangan', 'amount' => 'kolom nominal', 'debit' => 'kolom debet', 'credit' => 'kolom kredit'];
    }

    /** Pemetaan dari user, atau null jika belum dikirim (pakai tebakan otomatis). */
    public function mapping(): ?array
    {
        if (! $this->filled('date')) {
            return null;
        }

        $v = $this->validated();
        $int = fn ($k) => isset($v[$k]) ? (int) $v[$k] : null;
        $split = $int('debit') !== null && $int('credit') !== null;

        return [
            'date' => (int) $v['date'],
            'description' => (int) $v['description'],
            'amount' => $split ? null : $int('amount'),
            'debit' => $split ? $int('debit') : null,
            'credit' => $split ? $int('credit') : null,
            'type' => $split ? null : $int('type'),
            'positive_as' => $v['positive_as'] ?? 'income',
        ];
    }
}
