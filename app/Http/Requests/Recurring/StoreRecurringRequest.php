<?php

namespace App\Http\Requests\Recurring;

use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRecurringRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', RecurringTransaction::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->amount)) {
            $this->merge(['amount' => preg_replace('/\D/', '', $this->amount)]);
        }
        if (is_string($this->wallet)) {
            $this->merge(['wallet' => trim($this->wallet)]);
        }
        if ($this->category_id === '') {
            $this->merge(['category_id' => null]);
        }
        // Form punya dua input hari (tanggal & hari minggu); pakai yang sesuai frekuensi.
        $this->merge(['day' => $this->frequency === 'weekly' ? $this->weekday : $this->month_day]);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Transaction::TYPES)],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('workspace_id', $this->user()->current_workspace_id)],
            'wallet' => ['required', 'string', 'max:50'],
            'note' => ['required', 'string', 'max:255'],
            'frequency' => ['required', Rule::in(array_keys(RecurringTransaction::FREQUENCIES))],
            'day' => ['required', 'integer', 'min:1', $this->frequency === 'weekly' ? 'max:7' : 'max:31'],
            'start_date' => ['required', 'date', 'after_or_equal:'.now()->subYear()->toDateString(), 'before_or_equal:'.now()->addYear()->toDateString()],
        ];
    }

    public function messages(): array
    {
        return ['note.required' => 'Beri nama transaksi rutin ini, misalnya "Bayar kos".'];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || empty($this->input('category_id'))) {
                return;
            }
            if (Category::whereKey($this->input('category_id'))->value('type') !== $this->input('type')) {
                $validator->errors()->add('category_id', 'Kategori tidak sesuai dengan tipe transaksi.');
            }
        }];
    }
}
