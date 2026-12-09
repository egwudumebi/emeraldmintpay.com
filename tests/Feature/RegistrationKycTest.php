<?php

namespace Tests\Feature;

use App\AuditAction;
use App\CorporateEntity;
use App\EmploymentStatus;
use App\IdentityStatus;
use App\Models\User;
use App\MonthlyActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationKycTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_application_records_the_customer_identification_details_and_goes_to_review(): void
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'tax_id' => '123456789',
            'source_of_funds' => ['salary', 'savings'],
        ]))->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'ada@emeraldmint.test')->firstOrFail();
        $this->assertSame('Ada Grace Okafor', $user->name);
        $this->assertSame('+1 212 555 0100', $user->phone);
        $this->assertTrue($user->hasAcceptedCurrentTerms());
        $this->assertNull($user->getRawOriginal('transfer_pin'));

        $check = $user->identityCheck()->firstOrFail();
        $this->assertSame(IdentityStatus::Submitted, $check->status);
        $this->assertSame('Ada Grace Okafor', $check->legal_name);
        $this->assertSame('240 Greenwich Street', $check->address_line);
        $this->assertSame('Apt 12B', $check->address_line_2);
        $this->assertSame('New York', $check->city);
        $this->assertSame('NY', $check->state);
        $this->assertSame('10007', $check->postal_code);
        $this->assertSame('United States', $check->country);
        $this->assertSame('1990-04-02', $check->date_of_birth?->toDateString());
        $this->assertSame('United States', $check->nationality);
        $this->assertSame(EmploymentStatus::Employed, $check->employment_status);
        $this->assertSame('Software engineer', $check->occupation);
        $this->assertSame(['salary', 'savings'], $check->source_of_funds);
        $this->assertSame(MonthlyActivity::UpToFiveThousand, $check->expected_monthly_activity);
        $this->assertNotNull($check->esign_consented_at);
        $this->assertNotNull($check->tax_certified_at);
        $this->assertNull($check->document_path);

        $this->assertSame('ssn', $check->tax_id_type);
        $this->assertSame('123-45-6789', $check->tax_id);
        $this->assertSame('•••-••-6789', $check->maskedTaxId());
        $rawTaxId = (string) DB::table('identity_checks')->where('id', $check->id)->value('tax_id');
        $this->assertStringNotContainsString('6789', $rawTaxId);
        $this->assertArrayNotHasKey('tax_id', $check->toArray());
    }

    public function test_the_application_requires_every_step(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'entity' => 'personal',
            'country' => 'United States',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors([
            'first_name', 'last_name', 'email', 'phone', 'address_line', 'city', 'state', 'postal_code',
            'date_of_birth', 'citizenship', 'tax_id', 'employment_status', 'source_of_funds',
            'expected_monthly_activity', 'esign_consent', 'agreements', 'tax_certification', 'password',
        ]);
        $response->assertSessionDoesntHaveErrors(['document_file', 'transaction_pin']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_applicants_must_be_adults_at_a_physical_address_with_a_valid_tax_id(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), $this->registrationDetails([
            'date_of_birth' => now()->subYears(17)->toDateString(),
            'address_line' => 'PO Box 1200',
            'postal_code' => '1000',
            'tax_id' => '000-12-3456',
            'phone' => 'call me',
            'country' => 'Atlantis',
        ]));

        $response->assertSessionHasErrors([
            'date_of_birth' => 'You must be at least 18 to open an account.',
            'address_line' => 'Enter a physical street address. P.O. boxes cannot be used.',
            'phone' => 'Enter a valid mobile number, including the country code.',
            'country' => 'Choose your country of residence from the list.',
        ]);
        $this->assertDatabaseCount('users', 0);

        $this->from(route('register'))->post(route('register.store'), $this->registrationDetails([
            'postal_code' => '1000',
            'tax_id' => '666-12-3456',
        ]))->assertSessionHasErrors([
            'postal_code' => 'Enter a 5-digit ZIP code.',
            'tax_id' => 'That Social Security number is not valid. Check the number and try again.',
        ]);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_itin_is_accepted_and_an_occupation_is_only_needed_when_working(): void
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'tax_id' => '912-70-1234',
            'employment_status' => 'student',
            'occupation' => '',
        ]))->assertRedirect(route('verification.notice'));

        $check = User::query()->firstOrFail()->identityCheck()->firstOrFail();
        $this->assertSame('itin', $check->tax_id_type);
        $this->assertSame(EmploymentStatus::Student, $check->employment_status);
        $this->assertNull($check->occupation);

        $this->from(route('register'))->post(route('register.store'), $this->registrationDetails([
            'email' => 'worker@emeraldmint.test',
            'employment_status' => 'employed',
            'occupation' => '',
        ]))->assertSessionHasErrors(['occupation' => 'Enter your occupation.']);
    }

    public function test_applicants_outside_the_united_states_skip_the_ssn_and_w9(): void
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'country' => 'Nigeria',
            'state' => 'Lagos',
            'postal_code' => '',
            'citizenship' => 'Nigeria',
            'tax_id' => '',
            'tax_certification' => '',
        ]))->assertRedirect(route('verification.notice'));

        $check = User::query()->firstOrFail()->identityCheck()->firstOrFail();
        $this->assertSame('Nigeria', $check->country);
        $this->assertSame('Lagos', $check->state);
        $this->assertNull($check->tax_id);
        $this->assertNull($check->tax_certified_at);
    }

    public function test_a_business_account_requires_the_business_details(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), $this->registrationDetails([
            'entity' => 'business',
            'business_name' => '',
            'business_structure' => '',
            'ein' => '1234',
            'business_role' => '',
        ]));

        $response->assertSessionHasErrors([
            'business_name' => 'Enter the business\'s legal name.',
            'business_structure' => 'Choose how the business is set up.',
            'ein' => 'Enter the 9-digit EIN, for example 12-3456789.',
            'business_role' => 'Enter your role at the business.',
        ]);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_business_account_records_the_company_and_its_representative(): void
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'entity' => 'business',
            'business_name' => 'Ada Holdings LLC',
            'business_structure' => 'llc',
            'ein' => '123456789',
            'business_role' => 'Managing member',
        ]))->assertRedirect(route('verification.notice'));

        $user = User::query()->firstOrFail();
        $check = $user->identityCheck()->firstOrFail();

        $this->assertSame(CorporateEntity::Business, $user->entity);
        $this->assertSame('Ada Holdings LLC', $check->legal_name);
        $this->assertSame('12-3456789', $check->registration_number);
        $this->assertSame('llc', $check->business_structure);
        $this->assertSame([['name' => $user->fullName(), 'role' => 'Managing member']], $check->owners);
    }

    public function test_a_personal_account_ignores_business_fields(): void
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'entity' => 'personal',
            'business_name' => 'Should Not Be Stored',
            'ein' => 'not-an-ein',
        ]))->assertRedirect(route('verification.notice'));

        $check = User::query()->firstOrFail()->identityCheck()->firstOrFail();

        $this->assertSame(User::query()->firstOrFail()->fullName(), $check->legal_name);
        $this->assertNull($check->registration_number);
        $this->assertNull($check->business_structure);
    }

    public function test_a_submitted_application_cannot_be_edited_while_in_review(): void
    {
        $user = $this->signUp(requestDocument: false);

        $page = $this->actingAs($user)->get(route('desk.identity'));
        $page->assertOk();
        $page->assertDontSee('Continue to ID document');

        $this->actingAs($user)->from(route('desk.identity'))->post(route('desk.identity.update'), $this->identityDetails())
            ->assertSessionHasErrors(['legal_name' => 'That identity check is already with staff.']);
    }

    public function test_when_staff_ask_for_an_id_the_customer_uploads_an_encrypted_copy(): void
    {
        $user = $this->signUp();

        $page = $this->actingAs($user)->get(route('desk.identity'));
        $page->assertOk();
        $page->assertSee('Ada Grace Okafor');
        $page->assertSee('Upload a photo or scan of your ID');

        $this->actingAs($user)->post(route('desk.identity.update'), $this->identityDetails([
            'document_number' => 'a1234 5678',
            'document_file' => UploadedFile::fake()->createWithContent('passport.png', 'PASSPORT-IMAGE-BYTES'),
        ]))->assertRedirect(route('desk.identity'));

        $check = $user->identityCheck()->firstOrFail();
        $this->assertSame(IdentityStatus::Submitted, $check->status);
        $this->assertSame('1990-04-02', $check->date_of_birth?->toDateString());
        $this->assertSame('Nigerian', $check->nationality);
        $this->assertSame('Software engineer', $check->occupation);
        $this->assertSame('240 Greenwich Street', $check->address_line);
        $this->assertSame('Apt 12B', $check->address_line_2);
        $this->assertSame('New York', $check->city);
        $this->assertSame('NY', $check->state);
        $this->assertSame('10007', $check->postal_code);
        $this->assertSame('passport', $check->document_type);
        $this->assertSame('A12345678', $check->document_number);
        $this->assertSame('Nigeria', $check->issuing_country);
        $this->assertNotNull($check->document_expires_at);

        $this->assertNotNull($check->document_path);
        Storage::disk('local')->assertExists($check->document_path);
        $stored = Storage::disk('local')->get($check->document_path);
        $this->assertStringNotContainsString('PASSPORT-IMAGE-BYTES', (string) $stored);
        $this->assertSame('PASSPORT-IMAGE-BYTES', Crypt::decryptString((string) $stored));
    }

    public function test_verification_requires_an_adult_with_an_unexpired_supported_document(): void
    {
        $user = $this->signUp();

        $response = $this->actingAs($user)->from(route('desk.identity'))->post(route('desk.identity.update'), $this->identityDetails([
            'date_of_birth' => now()->subYears(17)->toDateString(),
            'document_expires_at' => now()->subDay()->toDateString(),
            'document_type' => 'library_card',
            'document_file' => UploadedFile::fake()->create('passport.exe', 10, 'application/octet-stream'),
            'issuing_country' => 'Narnia',
        ]));

        $response->assertRedirect(route('desk.identity'));
        $response->assertSessionHasErrors([
            'date_of_birth' => 'You must be at least 18 to hold an account.',
            'document_expires_at' => 'That document has expired. Use a valid ID.',
            'document_type' => 'Choose a passport, national ID card or driver\'s licence.',
            'document_file' => 'Upload the ID as a JPG, PNG or PDF.',
            'issuing_country' => 'Choose the issuing country from the list.',
        ]);
        $this->assertSame(IdentityStatus::NeedsInformation, $user->identityCheck()->firstOrFail()->status);
    }

    public function test_verification_requires_an_upload_until_one_is_on_file(): void
    {
        $user = $this->signUp();

        $this->actingAs($user)->from(route('desk.identity'))->post(route('desk.identity.update'), $this->identityDetails([
            'document_file' => null,
        ]))->assertSessionHasErrors(['document_file' => 'Upload a photo or scan of your ID document.']);

        $this->actingAs($user)->post(route('desk.identity.update'), $this->identityDetails())->assertSessionHasNoErrors();
        $check = $user->identityCheck()->firstOrFail();
        $firstPath = $check->document_path;
        $check->update(['status' => IdentityStatus::NeedsInformation]);

        $details = $this->identityDetails(['document_file' => null, 'occupation' => 'Architect']);
        Storage::disk('local')->put((string) $firstPath, 'kept');

        $this->actingAs($user)->post(route('desk.identity.update'), $details)->assertSessionHasNoErrors();

        $check->refresh();
        $this->assertSame($firstPath, $check->document_path);
        $this->assertSame('Architect', $check->occupation);
    }

    public function test_only_reviewing_staff_can_open_the_uploaded_document_and_each_view_is_audited(): void
    {
        $customer = $this->signUp();
        $this->actingAs($customer)->post(route('desk.identity.update'), $this->identityDetails([
            'document_file' => UploadedFile::fake()->createWithContent('id.pdf', '%PDF-1.4 ID'),
        ]));
        $check = $customer->identityCheck()->firstOrFail();
        $reviewer = User::factory()->reviewer()->create();
        $operator = User::factory()->operator()->create();

        $this->actingAs($customer)->get(route('operations.identity.document', $check))->assertForbidden();
        $this->actingAs($operator)->get(route('operations.identity.document', $check))->assertForbidden();

        $response = $this->actingAs($reviewer)->get(route('operations.identity.document', $check));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('%PDF-1.4 ID', $response->getContent());
        $this->assertDatabaseHas('audit_events', [
            'actor_id' => $reviewer->id,
            'subject_id' => $customer->id,
            'action' => AuditAction::IdentityDocumentViewed->value,
        ]);
    }

    /**
     * Apply, confirm the email and, by default, have staff ask for an ID document.
     */
    private function signUp(bool $requestDocument = true): User
    {
        $this->post(route('register.store'), $this->registrationDetails())->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'ada@emeraldmint.test')->firstOrFail();
        $user->markEmailAsVerified();

        if ($requestDocument) {
            $user->identityCheck()->firstOrFail()->update([
                'status' => IdentityStatus::NeedsInformation,
                'staff_note' => 'Upload a photo of your ID.',
            ]);
        }

        return $user;
    }
}
