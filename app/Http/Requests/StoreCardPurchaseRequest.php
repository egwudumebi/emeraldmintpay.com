<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCardPurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'merchant' => trim((string) $this->input('merchant')),
            'amount' => trim((string) $this->input('amount')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'merchant' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/', 'not_in:0,0.0,0.00'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'merchant.required' => 'Enter the merchant.',
            'merchant.max' => 'Keep the merchant name under 120 characters.',
            'amount.required' => 'Enter an amount in dollars.',
            'amount.regex' => 'Enter an amount in dollars.',
            'amount.not_in' => 'Enter an amount in dollars.',
        ];
    }
}
