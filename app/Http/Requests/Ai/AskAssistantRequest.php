<?php

namespace App\Http\Requests\Ai;

use Illuminate\Foundation\Http\FormRequest;

class AskAssistantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->current_workspace_id !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->question)) {
            $this->merge(['question' => trim($this->question)]);
        }
    }

    public function rules(): array
    {
        return ['question' => ['required', 'string', 'min:3', 'max:500']];
    }

    public function attributes(): array
    {
        return ['question' => 'pertanyaan'];
    }
}
