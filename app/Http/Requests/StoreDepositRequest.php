<?php

namespace App\Http\Requests;

use App\DollarAccount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepositRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    protected $dontFlash = [
        'card_number',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $digits = preg_replace('/\D+/', '', (string) $this->input('card_number')) ?? '';

        $this->merge([
            'amount' => trim((string) $this->input('amount')),
            'card_number' => $digits !== '' ? $digits : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'bucket' => ['required', Rule::in(DollarAccount::values())],
            'amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/', 'not_in:0,0.0,0.00'],
            'method' => ['required', Rule::in(['card', 'wire', 'ach'])],
            'card_number' => ['nullable', 'regex:/^\d{4,19}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bucket.required' => 'Choose a dollar account.',
            'bucket.in' => 'Choose a dollar account.',
            'amount.required' => 'Enter an amount in dollars.',
            'amount.regex' => 'Enter an amount in dollars.',
            'amount.not_in' => 'Enter an amount in dollars.',
            'method.required' => 'Choose a deposit method.',
            'method.in' => 'Choose a deposit method.',
            'card_number.regex' => 'Enter a card number with 4 to 19 digits.',
        ];
    }
}
