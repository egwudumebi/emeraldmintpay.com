<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreIdentityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if (! $user instanceof User || ! $user->entity->isOrganization()) {
            return;
        }

        $owners = collect($this->input('owners', []))
            ->filter(function (mixed $owner): bool {
                return is_array($owner) && (filled($owner['name'] ?? null) || filled($owner['role'] ?? null));
            })
            ->values()
            ->all();

        $this->merge(['owners' => $owners]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $organization = $user instanceof User && $user->entity->isOrganization();

        $rules = [
            'legal_name' => ['required', 'string', 'max:120'],
            'country' => ['required', 'string', 'max:80'],
            'document_type' => ['nullable', 'string', 'max:50'],
            'document_number' => ['nullable', 'string', 'max:50'],
            'issuing_country' => ['nullable', 'string', 'max:80'],
            'address_line' => ['nullable', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'liveness_verified' => ['nullable', 'boolean'],
            'liveness_reference' => ['nullable', 'string', 'max:80'],
        ];

        if ($organization) {
            $rules['registration_number'] = ['required', 'string', 'max:40'];
            $rules['owners'] = ['required', 'array', 'min:1', 'max:4'];
            $rules['owners.*.name'] = ['required', 'string', 'max:120'];
            $rules['owners.*.role'] = ['required', 'string', 'max:80'];
        } else {
            $rules['date_of_birth'] = ['required', 'date', 'before:today', 'after:1900-01-01'];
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
            'country.required' => 'Enter the country.',
            'date_of_birth.required' => 'Enter the date of birth.',
            'date_of_birth.date' => 'Enter the date of birth.',
            'date_of_birth.before' => 'Enter a date of birth in the past.',
            'date_of_birth.after' => 'Enter a date of birth in the past.',
            'registration_number.required' => 'Enter the registration number.',
            'owners.required' => 'Name at least one owner.',
            'owners.min' => 'Name at least one owner.',
            'owners.*.name.required' => 'Enter the owner name.',
            'owners.*.role.required' => 'Enter the owner role.',
        ];
    }
}
