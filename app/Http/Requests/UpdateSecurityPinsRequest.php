<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSecurityPinsRequest extends FormRequest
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
            'kind' => ['required', 'in:login,transfer'],
            'current_pin' => ['nullable', 'digits:4'],
            'pin' => ['required', 'digits:4'],
            'pin_confirmation' => ['required', 'same:pin'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kind.required' => 'Choose which PIN to update.',
            'kind.in' => 'Choose which PIN to update.',
            'current_pin.digits' => 'Enter a 4-digit PIN.',
            'pin.required' => 'Enter a 4-digit PIN.',
            'pin.digits' => 'Enter a 4-digit PIN.',
            'pin_confirmation.required' => 'Confirm the PIN.',
            'pin_confirmation.same' => 'The PIN confirmation does not match.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $user = $this->user();
            $kind = $this->string('kind')->toString();
            $attribute = $kind === 'login' ? 'login_pin' : 'transfer_pin';
            $other = $kind === 'login' ? 'transfer_pin' : 'login_pin';
            $existing = $user?->getRawOriginal($attribute);
            $pin = $this->string('pin')->toString();

            if (filled($existing) && ! password_verify($this->string('current_pin')->toString(), (string) $existing)) {
                $validator->errors()->add('current_pin', 'That current PIN does not match.');
            }

            $otherHash = $user?->getRawOriginal($other);

            if (filled($otherHash) && password_verify($pin, (string) $otherHash)) {
                $validator->errors()->add('pin', 'Use a different PIN for login and transfer.');
            }
        });
    }
}
