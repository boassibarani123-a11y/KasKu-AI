<?php

namespace App\Http\Requests\Transactions;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Transaction::class);
    }

    protected function prepareForValidation(): void
    {
        // Form web mengirim "22.000"; ubah jadi angka bulat rupiah.
        if (is_string($this->amount)) {
            $this->merge(['amount' => preg_replace('/\D/', '', $this->amount)]);
        }

        if (is_string($this->wallet)) {
            $this->merge(['wallet' => trim($this->wallet)]);
        }

        if ($this->category_id === '') {
            $this->merge(['category_id' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Transaction::TYPES)],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'transaction_date' => ['required', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:'.now()->addYear()->toDateString()],
            'category_id' => [
                'nullable', 'integer',
                // Hanya kategori milik workspace aktif.
                Rule::exists('categories', 'id')->where('workspace_id', $this->user()->current_workspace_id),
            ],
            'wallet' => ['required', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:255'],
            // Transaksi dari hasil scan struk (setelah dikoreksi user).
            'receipt_scan_id' => [
                'nullable', 'integer',
                Rule::exists('receipt_scans', 'id')
                    ->where('workspace_id', $this->user()->current_workspace_id)
                    ->where('status', 'done')
                    ->whereNull('transaction_id'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.min' => 'Nominal wajib diisi dan harus lebih dari Rp 0.',
            'amount.integer' => 'Nominal harus berupa angka bulat rupiah.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || empty($this->input('category_id'))) {
                return;
            }

            $type = $this->input('type', $this->route('transaction')?->type);
            $categoryType = Category::whereKey($this->input('category_id'))->value('type');

            if ($categoryType !== null && $categoryType !== $type) {
                $validator->errors()->add('category_id', 'Kategori tidak sesuai dengan tipe transaksi.');
            }
        }];
    }
}
