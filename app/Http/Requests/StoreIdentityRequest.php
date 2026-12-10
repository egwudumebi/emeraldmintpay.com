<?php

namespace App\Http\Requests;

use App\Countries;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIdentityRequest extends FormRequest
{
    /**
     * Government ID documents accepted for verification.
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
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if ($this->filled('document_number')) {
            $normalized['document_number'] = strtoupper((string) preg_replace('/[\s-]+/', '', (string) $this->input('document_number')));
        }

        $user = $this->user();

        if ($user instanceof User && $user->entity->isOrganization()) {
            $normalized['owners'] = collect($this->input('owners', []))
                ->filter(function (mixed $owner): bool {
                    return is_array($owner) && (filled($owner['name'] ?? null) || filled($owner['role'] ?? null));
                })
                ->values()
                ->all();
        }

        $this->merge($normalized);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $organization = $user instanceof User && $user->entity->isOrganization();
        $hasDocumentOnFile = $user instanceof User && filled($user->identityCheck()->value('document_path'));
        $hasSelfieOnFile = $user instanceof User && filled($user->identityCheck()->value('selfie_path'));

        $rules = [
            'legal_name' => ['required', 'string', 'max:120'],
            'country' => ['required', 'string', Rule::in(Countries::names())],
            'address_line' => ['required', 'string', 'max:160'],
            'address_line_2' => ['nullable', 'string', 'max:160'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString(), 'after:1900-01-01'],
            'nationality' => ['required', 'string', 'max:80'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'document_type' => ['required', Rule::in(array_keys(self::DOCUMENT_TYPES))],
            'document_number' => ['required', 'string', 'regex:/^[A-Z0-9]{5,20}$/'],
            'issuing_country' => ['required', 'string', Rule::in(Countries::names())],
            'document_expires_at' => ['required', 'date', 'after:today'],
            'document_file' => [$hasDocumentOnFile ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:8192'],
            'selfie_file' => [$hasSelfieOnFile ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'consent' => ['accepted'],
        ];

        if ($organization) {
            $rules['registration_number'] = ['required', 'string', 'max:40'];
            $rules['owners'] = ['required', 'array', 'min:1', 'max:4'];
            $rules['owners.*.name'] = ['required', 'string', 'max:120'];
            $rules['owners.*.role'] = ['required', 'string', 'max:80'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'legal_name.required' => 'Enter the legal name.',
            'country.required' => 'Choose the country.',
            'country.in' => 'Choose the country from the list.',
            'address_line.required' => 'Enter the street address.',
            'city.required' => 'Enter the city.',
            'date_of_birth.required' => 'Enter the date of birth.',
            'date_of_birth.date' => 'Enter the date of birth.',
            'date_of_birth.before_or_equal' => 'You must be at least 18 to hold an account.',
            'date_of_birth.after' => 'Enter a valid date of birth.',
            'nationality.required' => 'Enter your nationality.',
            'occupation.required' => 'Enter your occupation.',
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
            'selfie_file.required' => 'Take a selfie so we can match you to your ID.',
            'selfie_file.mimes' => 'The selfie must be a JPG, PNG or WebP photo.',
            'selfie_file.max' => 'The selfie must be 8 MB or smaller.',
            'consent.accepted' => 'Confirm your details and agree to the identity check.',
            'registration_number.required' => 'Enter the registration number.',
            'owners.required' => 'Name at least one owner.',
            'owners.min' => 'Name at least one owner.',
            'owners.*.name.required' => 'Enter the owner name.',
            'owners.*.role.required' => 'Enter the owner role.',
        ];
    }
}
