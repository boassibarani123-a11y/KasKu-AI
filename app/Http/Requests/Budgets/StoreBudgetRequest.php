<?php

namespace App\Http\Requests\Budgets;

use App\Models\Budget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Budget::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->amount)) {
            $this->merge(['amount' => preg_replace('/\D/', '', $this->amount)]);
        }
    }

    public function rules(): array
    {
        return [
            'category_id' => [
                'required', 'integer',
                Rule::exists('categories', 'id')
                    ->where('workspace_id', $this->user()->current_workspace_id)
                    ->where('type', 'expense'),
            ],
            'month' => ['required', 'date_format:Y-m'],
            'amount' => ['required', 'integer', 'min:1000', 'max:999999999999'],
        ];
    }

    public function messages(): array
    {
        return ['category_id.exists' => 'Anggaran hanya untuk kategori pengeluaran milikmu.'];
    }
}
