<?php

namespace App\Http\Requests\Imports;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;

class UploadCsvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Transaction::class);
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel,text/x-csv', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'File harus berformat CSV.',
            'file.mimetypes' => 'File harus berformat CSV.',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ];
    }
}
