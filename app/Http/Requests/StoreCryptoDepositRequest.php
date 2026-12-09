<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCryptoDepositRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount' => trim((string) $this->input('amount')),
            'txid' => trim((string) $this->input('txid')),
            'assigned_address' => trim((string) $this->input('assigned_address')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'currency' => ['required', Rule::in(['BTC', 'ETH', 'USDT', 'USDC'])],
            'network' => ['required', 'string', 'max:64'],
            'assigned_address' => ['required', 'string', 'max:128'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'txid' => ['required', 'string', 'min:8', 'max:128'],
            'bucket' => ['nullable', 'string', 'in:operating,reserve,payroll,spot'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'currency.required' => 'Select a cryptocurrency to deposit.',
            'currency.in' => 'Selected cryptocurrency is not supported.',
            'network.required' => 'Choose a blockchain network.',
            'assigned_address.required' => 'A valid deposit address is required.',
            'amount.required' => 'Enter the amount of crypto transferred.',
            'amount.numeric' => 'Deposit amount must be a valid number.',
            'amount.gt' => 'Deposit amount must be greater than zero.',
            'txid.required' => 'Provide the transaction hash / TXID from your wallet or exchange.',
            'txid.min' => 'Please enter a valid blockchain transaction hash.',
        ];
    }
}
