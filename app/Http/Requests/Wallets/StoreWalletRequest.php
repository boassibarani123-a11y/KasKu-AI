<?php

namespace App\Http\Requests\Wallets;

use App\Models\Wallet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWalletRequest extends FormRequest
{
    public function authorize(): bool
    {
        $wallet = $this->route('wallet');

        return $wallet ? $this->user()->can('update', $wallet) : $this->user()->can('create', Wallet::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim(preg_replace('/\s+/', ' ', $this->name)) : $this->name,
            // "1.500.000" atau "-250.000" (kartu kredit) -> bilangan bulat
            'opening_balance' => is_string($this->opening_balance)
                ? (str_starts_with(trim($this->opening_balance), '-') ? '-' : '').preg_replace('/\D/', '', $this->opening_balance)
                : $this->opening_balance,
        ]);

        if (in_array($this->opening_balance, [null, '', '-'], true)) {
            $this->merge(['opening_balance' => 0]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('wallets', 'name')
                    ->where('workspace_id', $this->user()->current_workspace_id)
                    ->ignore($this->route('wallet')),
            ],
            'icon' => ['required', Rule::in(array_keys(Wallet::ICONS))],
            'opening_balance' => ['required', 'integer', 'min:-999999999999', 'max:999999999999'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Nama dompet ini sudah ada.'];
    }
}
