<?php

namespace App\Http\Requests;

use App\CardTier;
use App\DollarAccount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCardApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tier = CardTier::resolve($this->input('card_tier'));
        $maxLimit = (int) $tier->maxLimit();
        $isBalance = $this->input('payment_method', 'crypto') === 'balance';

        return [
            'label' => ['required', 'string', 'min:2', 'max:50'],
            'card_tier' => ['nullable', 'string', 'max:50'],
            'card_type' => ['nullable', 'string', 'in:virtual,physical_metal'],
            'bucket' => ['nullable', 'string', Rule::in(array_column(DollarAccount::cases(), 'value'))],
            'spend_limit' => ['nullable', 'numeric', 'min:50', 'max:'.$maxLimit],
            'payment_method' => ['nullable', 'string', 'in:crypto,balance'],
            'currency' => [$isBalance ? 'nullable' : 'required', 'string', 'in:USDT,USDC,BTC,ETH,USD'],
            'crypto_network' => [$isBalance ? 'nullable' : 'required', 'string', 'max:64'],
            'assigned_address' => [$isBalance ? 'nullable' : 'required', 'string', 'max:128'],
            'amount_paid' => [$isBalance ? 'nullable' : 'required', 'numeric', 'gt:0'],
            'txid' => [$isBalance ? 'nullable' : 'required', 'string', 'min:6', 'max:128'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $tier = CardTier::resolve($this->input('card_tier'));

        return [
            'spend_limit.max' => 'The monthly spend limit for '.$tier->value.' cannot exceed $'.number_format($tier->maxLimit(), 0).'.',
        ];
    }
}
