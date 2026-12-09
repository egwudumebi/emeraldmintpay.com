<?php

namespace App\Http\Requests\Auth;

use App\BusinessStructure;
use App\CorporateEntity;
use App\Countries;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    /**
     * Identity documents accepted at registration.
     *
     * @var array<string, string>
     */
    public const DOCUMENT_TYPES = [
        'passport' => 'Passport',
        'national_id' => 'National ID card',
        'drivers_license' => "Driver's licence",
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [
            'document_number' => strtoupper((string) preg_replace('/[\s-]+/', '', (string) $this->input('document_number'))),
        ];

        $einDigits = (string) preg_replace('/\D+/', '', (string) $this->input('ein'));

        if (strlen($einDigits) === 9) {
            $normalized['ein'] = substr($einDigits, 0, 2).'-'.substr($einDigits, 2);
        }

        $this->merge($normalized);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s().-]{7,20}$/'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString(), 'after:1900-01-01'],
            'nationality' => ['required', 'string', 'max:80'],
            'occupation' => ['required', 'string', 'max:120'],
            'address_line' => ['required', 'string', 'max:160'],
            'address_line_2' => ['nullable', 'string', 'max:160'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'country' => ['required', 'string', Rule::in(Countries::names())],
            'document_type' => ['required', Rule::in(array_keys(self::DOCUMENT_TYPES))],
            'document_number' => ['required', 'string', 'regex:/^[A-Z0-9]{5,20}$/'],
            'issuing_country' => ['required', 'string', Rule::in(Countries::names())],
            'document_expires_at' => ['required', 'date', 'after:today'],
            'document_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:8192'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'entity' => ['required', Rule::enum(CorporateEntity::class)],
            'business_name' => ['exclude_unless:entity,business', 'required', 'string', 'max:160'],
            'business_structure' => ['exclude_unless:entity,business', 'required', Rule::enum(BusinessStructure::class)],
            'ein' => ['exclude_unless:entity,business', 'required', 'string', 'regex:/^\d{2}-\d{7}$/'],
            'business_role' => ['exclude_unless:entity,business', 'required', 'string', 'max:80'],
            'transaction_pin' => ['nullable', 'digits:4'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'first_name.required' => 'Enter your first name as it appears on your ID.',
            'last_name.required' => 'Enter your last name as it appears on your ID.',
            'email.required' => 'Enter an email for the new account.',
            'email.unique' => 'An account already uses that email.',
            'phone.required' => 'Enter a phone number.',
            'phone.regex' => 'Enter a valid phone number, including the country code.',
            'date_of_birth.required' => 'Enter your date of birth.',
            'date_of_birth.before_or_equal' => 'You must be at least 18 to open an account.',
            'date_of_birth.after' => 'Enter a valid date of birth.',
            'nationality.required' => 'Enter your nationality.',
            'occupation.required' => 'Enter your occupation.',
            'address_line.required' => 'Enter your street address.',
            'city.required' => 'Enter your city.',
            'country.required' => 'Choose your country of residence.',
            'country.in' => 'Choose your country of residence from the list.',
            'document_type.required' => 'Choose an ID document type.',
            'document_type.in' => 'Choose a passport, national ID card or driver\'s licence.',
            'document_number.required' => 'Enter the document number.',
            'document_number.regex' => 'Enter the document number using letters and digits only.',
            'issuing_country.required' => 'Choose the country that issued the document.',
            'issuing_country.in' => 'Choose the issuing country from the list.',
            'document_expires_at.required' => 'Enter the document expiry date.',
            'document_expires_at.after' => 'That document has expired. Use a valid ID.',
            'document_file.required' => 'Upload a photo or scan of your ID document.',
            'document_file.mimes' => 'Upload the ID as a JPG, PNG or PDF.',
            'document_file.max' => 'The ID upload must be 8 MB or smaller.',
            'password.required' => 'Choose a password.',
            'password.min' => 'Use at least 8 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
            'entity.required' => 'Choose an account type.',
            'business_name.required' => 'Enter the business\'s legal name.',
            'business_structure.required' => 'Choose how the business is set up.',
            'ein.required' => 'Enter the business\'s EIN.',
            'ein.regex' => 'Enter the 9-digit EIN, for example 12-3456789.',
            'business_role.required' => 'Enter your role at the business.',
            'transaction_pin.digits' => 'Enter a 4-digit transaction PIN.',
        ];
    }
}
