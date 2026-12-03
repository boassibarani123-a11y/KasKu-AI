<?php

namespace App\Http\Requests\Goals;

use App\Models\SavingsGoal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', SavingsGoal::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->target_amount)) {
            $this->merge(['target_amount' => preg_replace('/\D/', '', $this->target_amount)]);
        }
        if ($this->deadline === '') {
            $this->merge(['deadline' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'icon' => ['required', Rule::in(array_keys(SavingsGoal::ICONS))],
            'target_amount' => ['required', 'integer', 'min:1000', 'max:999999999999'],
            'deadline' => ['nullable', 'date', 'after:today', 'before_or_equal:'.now()->addYears(30)->toDateString()],
        ];
    }

    public function messages(): array
    {
        return ['deadline.after' => 'Tenggat harus setelah hari ini.'];
    }
}
