<?php

namespace App\Http\Requests;

use App\DollarAccount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferRequest extends FormRequest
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
        $accounts = DollarAccount::values();

        return [
            'amount' => ['required', 'numeric', 'gt:0'],
            'from' => ['required', Rule::in($accounts)],
            'to' => ['required', Rule::in($accounts), 'different:from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Enter an amount to move.',
            'amount.numeric' => 'Enter an amount to move.',
            'amount.gt' => 'Enter an amount to move.',
            'from.required' => 'Choose a dollar account.',
            'from.in' => 'Choose a dollar account.',
            'to.required' => 'Choose a dollar account.',
            'to.in' => 'Choose a dollar account.',
            'to.different' => 'Choose two different dollar accounts.',
        ];
    }
}
