<?php

namespace App\Http\Requests\Auth;

use App\BusinessStructure;
use App\CorporateEntity;
use App\Countries;
use App\EmploymentStatus;
use App\MonthlyActivity;
use App\SourceOfFunds;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public const UNITED_STATES = 'United States';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Whether the applicant says they live in the United States.
     */
    public function livesInUnitedStates(): bool
    {
        return $this->input('country') === self::UNITED_STATES;
    }

    /**
     * The kind of tax ID given: an SSN or ITIN for U.S. residents, otherwise a foreign tax ID.
     */
    public function taxIdType(): ?string
    {
        $taxId = (string) $this->input('tax_id');

        if ($taxId === '') {
            return null;
        }

        if (! $this->livesInUnitedStates()) {
            return 'foreign';
        }

        return str_starts_with($taxId, '9') ? 'itin' : 'ssn';
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        $einDigits = (string) preg_replace('/\D+/', '', (string) $this->input('ein'));

        if (strlen($einDigits) === 9) {
            $normalized['ein'] = substr($einDigits, 0, 2).'-'.substr($einDigits, 2);
        }

        if ($this->livesInUnitedStates()) {
            $taxDigits = (string) preg_replace('/\D+/', '', (string) $this->input('tax_id'));

            if (strlen($taxDigits) === 9) {
                $normalized['tax_id'] = substr($taxDigits, 0, 3).'-'.substr($taxDigits, 3, 2).'-'.substr($taxDigits, 5);
            }

            $normalized['state'] = strtoupper(trim((string) $this->input('state')));
        }

        $this->merge($normalized);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $unitedStates = $this->livesInUnitedStates();

        return [
            'entity' => ['required', Rule::enum(CorporateEntity::class)],
            'business_name' => ['exclude_unless:entity,business', 'required', 'string', 'max:160'],
            'business_structure' => ['exclude_unless:entity,business', 'required', Rule::enum(BusinessStructure::class)],
            'ein' => ['exclude_unless:entity,business', 'required', 'string', 'regex:/^\d{2}-\d{7}$/'],
            'business_role' => ['exclude_unless:entity,business', 'required', 'string', 'max:80'],

            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s().-]{7,20}$/'],

            'country' => ['required', 'string', Rule::in(Countries::names())],
            'address_line' => ['required', 'string', 'max:160', $this->rejectPostOfficeBoxes()],
            'address_line_2' => ['nullable', 'string', 'max:160', $this->rejectPostOfficeBoxes()],
            'city' => ['required', 'string', 'max:80'],
            'state' => $unitedStates ? ['required', 'string', 'size:2', 'alpha'] : ['nullable', 'string', 'max:80'],
            'postal_code' => $unitedStates ? ['required', 'regex:/^\d{5}(-\d{4})?$/'] : ['nullable', 'string', 'max:30'],

            'date_of_birth' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString(), 'after:1900-01-01'],
            'citizenship' => ['required', 'string', Rule::in(Countries::names())],
            'tax_id' => $unitedStates
                ? ['required', 'string', 'regex:/^\d{3}-\d{2}-\d{4}$/', $this->validUnitedStatesTaxId()]
                : ['nullable', 'string', 'max:30'],

            'employment_status' => ['required', Rule::enum(EmploymentStatus::class)],
            'occupation' => [Rule::requiredIf(fn (): bool => (bool) EmploymentStatus::tryFrom((string) $this->input('employment_status'))?->hasOccupation()), 'nullable', 'string', 'max:120'],
            'source_of_funds' => ['required', 'array', 'min:1'],
            'source_of_funds.*' => [Rule::enum(SourceOfFunds::class)],
            'expected_monthly_activity' => ['required', Rule::enum(MonthlyActivity::class)],

            'esign_consent' => ['accepted'],
            'agreements' => ['accepted'],
            'tax_certification' => $unitedStates ? ['accepted'] : ['nullable'],

            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'entity.required' => 'Choose an account type.',
            'business_name.required' => 'Enter the business\'s legal name.',
            'business_structure.required' => 'Choose how the business is set up.',
            'ein.required' => 'Enter the business\'s EIN.',
            'ein.regex' => 'Enter the 9-digit EIN, for example 12-3456789.',
            'business_role.required' => 'Enter your role at the business.',
            'first_name.required' => 'Enter your legal first name.',
            'last_name.required' => 'Enter your legal last name.',
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'An account already uses that email. Log in instead.',
            'phone.required' => 'Enter your mobile number.',
            'phone.regex' => 'Enter a valid mobile number, including the country code.',
            'country.required' => 'Choose your country of residence.',
            'country.in' => 'Choose your country of residence from the list.',
            'address_line.required' => 'Enter your street address.',
            'city.required' => 'Enter your city.',
            'state.required' => 'Enter your state.',
            'state.size' => 'Use the 2-letter state code, for example NY.',
            'state.alpha' => 'Use the 2-letter state code, for example NY.',
            'postal_code.required' => 'Enter your ZIP code.',
            'postal_code.regex' => 'Enter a 5-digit ZIP code.',
            'date_of_birth.required' => 'Enter your date of birth.',
            'date_of_birth.date' => 'Enter a valid date of birth.',
            'date_of_birth.before_or_equal' => 'You must be at least 18 to open an account.',
            'date_of_birth.after' => 'Enter a valid date of birth.',
            'citizenship.required' => 'Choose your country of citizenship.',
            'citizenship.in' => 'Choose your country of citizenship from the list.',
            'tax_id.required' => 'Enter your Social Security number or ITIN.',
            'tax_id.regex' => 'Enter all 9 digits of your SSN or ITIN.',
            'employment_status.required' => 'Choose your employment status.',
            'occupation.required' => 'Enter your occupation.',
            'source_of_funds.required' => 'Choose at least one source of funds.',
            'source_of_funds.min' => 'Choose at least one source of funds.',
            'expected_monthly_activity.required' => 'Choose how much you expect to move each month.',
            'esign_consent.accepted' => 'Consent to electronic communications to continue.',
            'agreements.accepted' => 'Accept the account agreements to continue.',
            'tax_certification.accepted' => 'Confirm the W-9 tax certification to continue.',
            'password.required' => 'Create a password.',
            'password.min' => 'Use at least 8 characters.',
            'password.confirmed' => 'The password confirmation does not match.',
        ];
    }

    /**
     * Federal rules require a physical street address, so P.O. boxes are refused.
     */
    private function rejectPostOfficeBoxes(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && preg_match('/\b(p\.?\s*o\.?\s*box|post\s+office\s+box|pmb)\b/i', $value) === 1) {
                $fail('Enter a physical street address. P.O. boxes cannot be used.');
            }
        };
    }

    /**
     * Rejects numbers the Social Security Administration never issues, and ITINs outside their ranges.
     */
    private function validUnitedStatesTaxId(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            [$area, $group, $serial] = explode('-', (string) $value);

            if (str_starts_with($area, '9')) {
                $middle = (int) $group;
                $itinGroup = ($middle >= 50 && $middle <= 65) || ($middle >= 70 && $middle <= 88) || ($middle >= 90 && $middle <= 92) || $middle >= 94;

                if (! $itinGroup) {
                    $fail('That ITIN is not valid. Check the number and try again.');
                }

                return;
            }

            if ($area === '000' || $area === '666' || $group === '00' || $serial === '0000') {
                $fail('That Social Security number is not valid. Check the number and try again.');
            }
        };
    }
}
