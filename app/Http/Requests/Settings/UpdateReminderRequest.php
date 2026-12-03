<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['reminder_enabled' => $this->boolean('reminder_enabled')]);
    }

    public function rules(): array
    {
        return [
            'reminder_enabled' => ['boolean'],
            'reminder_time' => ['required', 'date_format:H:i'],
        ];
    }
}
