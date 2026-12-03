<?php

namespace App\Http\Requests\Ai;

use Illuminate\Foundation\Http\FormRequest;

class UploadReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->current_workspace_id !== null;
    }

    public function rules(): array
    {
        return [
            'receipt' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=200,min_height=200,max_width=8000,max_height=8000'],
        ];
    }

    public function attributes(): array
    {
        return ['receipt' => 'foto struk'];
    }
}
