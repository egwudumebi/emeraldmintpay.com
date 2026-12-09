<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreBeneficiaryRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    protected $dontFlash = [
        'account_number',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'label' => trim((string) $this->input('label')),
            'account_name' => trim((string) $this->input('account_name')),
            'account_number' => preg_replace('/\D+/', '', (string) $this->input('account_number')) ?? '',
            'bank_name' => trim((string) $this->input('bank_name')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:80'],
            'account_name' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'string', 'min:4', 'max:17'],
            'bank_name' => ['required', 'string', 'max:120'],
            'currency' => ['required', 'in:USD,EUR,GBP'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'label.required' => 'Name the beneficiary.',
            'account_name.required' => 'Enter the account name.',
            'account_number.required' => 'Enter the account number.',
            'account_number.min' => 'Enter at least the last 4 digits.',
            'bank_name.required' => 'Enter the bank name.',
            'currency.required' => 'Choose a currency.',
            'currency.in' => 'Choose a currency.',
        ];
    }
}
