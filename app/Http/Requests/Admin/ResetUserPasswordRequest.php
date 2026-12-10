<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetUserPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('user'));
    }

    public function rules(): array
    {
        return ['password' => ['required', 'string', Password::min(8)]];
    }

    public function attributes(): array
    {
        return ['password' => 'kata sandi baru'];
    }
}
