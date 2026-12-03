<?php

namespace App\Http\Requests\Wallets;

use App\Models\WalletTransfer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', WalletTransfer::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->amount)) {
            $this->merge(['amount' => preg_replace('/\D/', '', $this->amount)]);
        }
    }

    public function rules(): array
    {
        $ownWallet = Rule::exists('wallets', 'id')->where('workspace_id', $this->user()->current_workspace_id);

        return [
            'from_wallet_id' => ['required', 'integer', $ownWallet],
            'to_wallet_id' => ['required', 'integer', 'different:from_wallet_id', $ownWallet],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'transfer_date' => ['required', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:'.now()->addYear()->toDateString()],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'to_wallet_id.different' => 'Dompet tujuan harus berbeda dengan dompet asal.',
            'from_wallet_id.exists' => 'Dompet tidak ditemukan.',
            'to_wallet_id.exists' => 'Dompet tidak ditemukan.',
        ];
    }
}
