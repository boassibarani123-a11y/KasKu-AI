<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    protected $errorBag = 'updatePassword';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        // Akun Google tanpa password boleh membuat password pertama tanpa password lama.
        $current = $this->user()->password === null ? ['nullable'] : ['required', 'current_password'];

        return [
            'current_password' => $current,
            'password' => ['required', Password::defaults(), 'confirmed'],
        ];
    }
}
