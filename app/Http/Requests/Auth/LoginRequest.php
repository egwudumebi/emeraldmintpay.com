<?php

namespace App\Http\Requests\Auth;

use App\CorporateEntity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoginRequest extends FormRequest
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
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'entity' => ['required', Rule::enum(CorporateEntity::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Enter the email on the account.',
            'password.required' => 'Enter your password.',
            'password.min' => 'Use at least 8 characters.',
            'entity.required' => 'Choose a corporate entity.',
        ];
    }
}
