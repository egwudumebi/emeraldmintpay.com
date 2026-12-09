<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTermsAcceptanceRequest extends FormRequest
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
        return [
            'terms' => ['accepted'],
            'privacy' => ['accepted'],
            'fees' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'terms.accepted' => 'Accept the terms.',
            'privacy.accepted' => 'Accept the privacy rules.',
            'fees.accepted' => 'Accept the fee schedule.',
        ];
    }
}
