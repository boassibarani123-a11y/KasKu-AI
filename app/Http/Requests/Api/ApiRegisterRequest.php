<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Auth\RegisterRequest;

class ApiRegisterRequest extends RegisterRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }
}
