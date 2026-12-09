<?php

namespace App\Http\Requests;

use App\Services\PreviewLedger;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConvertRequest extends FormRequest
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
        $currencies = PreviewLedger::currencies();

        return [
            'amount' => ['required', 'numeric', 'gt:0'],
            'from' => ['required', Rule::in($currencies)],
            'to' => ['required', Rule::in($currencies), 'different:from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Enter an amount before routing an order through the Emerald Liquidity Engine.',
            'amount.gt' => 'Enter an amount before routing an order through the Emerald Liquidity Engine.',
            'to.different' => 'Choose two different currencies.',
        ];
    }
}
