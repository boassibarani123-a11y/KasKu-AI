<?php

namespace App\Http\Requests\Transactions;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;

/**
 * Isian awal formulir "Catat transaksi" dari query string (mis. draf dari asisten AI).
 * Tidak pernah gagal: nilai yang tidak valid cukup diabaikan, karena ini hanya pra-isi dan
 * user tetap memeriksa lalu menekan Simpan (yang divalidasi penuh oleh StoreTransactionRequest).
 */
class PrefillTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Transaction::class);
    }

    public function rules(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function prefill(): array
    {
        $type = $this->query('type') === 'income' ? 'income' : 'expense';
        $values = ['type' => $type, 'transaction_date' => now()];

        $rules = [
            'amount' => ['integer', 'min:1', 'max:999999999999'],
            'note' => ['string', 'max:255'],
            'wallet' => ['string', 'max:50'],
            'transaction_date' => ['date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'category_id' => ['integer'],
        ];

        foreach ($rules as $field => $rule) {
            $value = $this->query($field);
            if (is_string($value) && $value !== '' && Validator::make([$field => $value], [$field => $rule])->passes()) {
                $values[$field] = $value;
            }
        }

        // Kategori harus milik workspace ini (global scope) dan cocok dengan tipenya.
        if (isset($values['category_id']) && ! Category::where('type', $type)->whereKey($values['category_id'])->exists()) {
            unset($values['category_id']);
        }

        return $values;
    }
}
