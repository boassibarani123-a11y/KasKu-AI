<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class DeleteAccountRequest extends FormRequest
{
    protected $errorBag = 'userDeletion';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        // Akun Google tanpa password mengonfirmasi dengan mengetik "HAPUS".
        return [
            'password' => $this->user()->password === null
                ? ['required', 'in:HAPUS']
                : ['required', 'current_password'],
        ];
    }

    public function messages(): array
    {
        return ['password.in' => 'Ketik HAPUS untuk mengonfirmasi.'];
    }
}
