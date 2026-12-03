<?php

namespace App\Http\Requests\Ai;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SuggestCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->current_workspace_id !== null;
    }

    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['income', 'expense'])],
        ];
    }
}
