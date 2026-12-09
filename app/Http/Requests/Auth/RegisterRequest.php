<?php

namespace App\Http\Requests\Auth;

use App\CorporateEntity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'entity' => ['required', Rule::enum(CorporateEntity::class)],
            'transaction_pin' => ['nullable', 'digits:4'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Enter an email for the new account.',
            'email.unique' => 'An account already uses that email.',
            'password.required' => 'Choose a password.',
            'password.min' => 'Use at least 8 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
            'entity.required' => 'Choose a corporate entity.',
            'transaction_pin.digits' => 'Enter a 4-digit transaction PIN.',
        ];
    }
}
