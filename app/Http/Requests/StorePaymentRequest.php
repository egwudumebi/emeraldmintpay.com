<?php

namespace App\Http\Requests;

use App\DollarAccount;
use App\PaymentDirection;
use App\PaymentRail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'routing_number' => preg_replace('/\D/', '', (string) $this->input('routing_number')) ?? '',
            'account_number' => preg_replace('/\D/', '', (string) $this->input('account_number')) ?? '',
            'amount' => trim((string) $this->input('amount')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rail' => ['required', Rule::enum(PaymentRail::class)],
            'direction' => ['required', Rule::enum(PaymentDirection::class)],
            'bucket' => ['required', Rule::in(DollarAccount::values())],
            'amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/', 'not_in:0,0.0,0.00'],
            'counterparty_name' => ['required', 'string', 'max:120'],
            'bank_name' => ['required', 'string', 'max:120'],
            'routing_number' => ['required', 'digits:9'],
            'account_number' => ['required', 'digits_between:4,17'],
            'account_type' => ['nullable', 'required_if:rail,ach', Rule::in(['checking', 'savings'])],
            'reference' => ['nullable', 'string', 'max:140'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rail.required' => 'Choose a wire or ACH.',
            'direction.required' => 'Choose send or receive.',
            'bucket.required' => 'Choose a dollar account.',
            'bucket.in' => 'Choose a dollar account.',
            'amount.required' => 'Enter an amount in dollars.',
            'amount.regex' => 'Enter an amount in dollars.',
            'amount.not_in' => 'Enter an amount in dollars.',
            'counterparty_name.required' => 'Enter the counterparty name.',
            'bank_name.required' => 'Enter the bank name.',
            'routing_number.required' => 'Enter a 9-digit routing number.',
            'routing_number.digits' => 'Enter a 9-digit routing number.',
            'account_number.required' => 'Enter the account number.',
            'account_number.digits_between' => 'Enter the account number.',
            'account_type.required_if' => 'Choose checking or savings.',
            'account_type.in' => 'Choose checking or savings.',
        ];
    }

    public function accountLast4(): string
    {
        return substr($this->string('account_number')->toString(), -4);
    }
}
