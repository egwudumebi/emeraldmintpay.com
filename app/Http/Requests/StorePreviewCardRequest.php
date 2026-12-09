<?php

namespace App\Http\Requests;

use App\DollarAccount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePreviewCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'label' => trim((string) $this->input('label')),
            'spend_limit' => trim((string) $this->input('spend_limit')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:40'],
            'bucket' => ['required', Rule::in(DollarAccount::values())],
            'spend_limit' => ['required', 'regex:/^\d+(\.\d{1,2})?$/', 'not_in:0,0.0,0.00'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'label.required' => 'Name the card.',
            'label.max' => 'Keep the card name under 40 characters.',
            'bucket.required' => 'Choose a dollar account.',
            'bucket.in' => 'Choose a dollar account.',
            'spend_limit.required' => 'Enter a ceiling in dollars.',
            'spend_limit.regex' => 'Enter a ceiling in dollars.',
            'spend_limit.not_in' => 'Enter a ceiling in dollars.',
        ];
    }
}
