<?php

namespace Tests\Feature;

use App\AuditAction;
use App\CorporateEntity;
use App\IdentityStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationKycTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_records_names_contact_address_and_identity_document(): void
    {
        $payload = $this->registrationDetails([
            'document_number' => 'a1234 5678',
            'document_file' => UploadedFile::fake()->createWithContent('passport.png', 'PASSPORT-IMAGE-BYTES'),
        ]);

        $this->post(route('register.store'), $payload)->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'ada@emeraldmint.test')->firstOrFail();
        $this->assertSame('Ada', $user->first_name);
        $this->assertSame('Grace', $user->middle_name);
        $this->assertSame('Okafor', $user->last_name);
        $this->assertSame('Ada Grace Okafor', $user->name);
        $this->assertSame('+1 212 555 0100', $user->phone);

        $check = $user->identityCheck()->firstOrFail();
        $this->assertSame(IdentityStatus::Draft, $check->status);
        $this->assertSame('Ada Grace Okafor', $check->legal_name);
        $this->assertSame('1990-04-02', $check->date_of_birth?->toDateString());
        $this->assertSame('Nigerian', $check->nationality);
        $this->assertSame('Software engineer', $check->occupation);
        $this->assertSame('240 Greenwich Street', $check->address_line);
        $this->assertSame('Apt 12B', $check->address_line_2);
        $this->assertSame('New York', $check->city);
        $this->assertSame('NY', $check->state);
        $this->assertSame('10007', $check->postal_code);
        $this->assertSame('United States', $check->country);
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

    public function test_registration_requires_the_kyc_details(): void
    {
        Storage::fake('local');

        $response = $this->from(route('register'))->post(route('register.store'), [
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'password_confirmation' => 'preview-pass',
            'entity' => 'personal',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors([
            'first_name', 'last_name', 'phone', 'date_of_birth', 'nationality', 'occupation',
            'address_line', 'city', 'country', 'document_number', 'issuing_country',
            'document_expires_at', 'document_file',
        ]);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_applicants_must_be_adults_with_an_unexpired_supported_document(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), $this->registrationDetails([
            'date_of_birth' => now()->subYears(17)->toDateString(),
            'document_expires_at' => now()->subDay()->toDateString(),
            'document_type' => 'library_card',
            'document_file' => UploadedFile::fake()->create('passport.exe', 10, 'application/octet-stream'),
            'phone' => 'call me',
        ]));

        $response->assertSessionHasErrors([
            'date_of_birth' => 'You must be at least 18 to open an account.',
            'document_expires_at' => 'That document has expired. Use a valid ID.',
            'document_type' => 'Choose a passport, national ID card or driver\'s licence.',
            'document_file' => 'Upload the ID as a JPG, PNG or PDF.',
            'phone' => 'Enter a valid phone number, including the country code.',
        ]);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_countries_must_come_from_the_list(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), $this->registrationDetails([
            'country' => 'Atlantis',
            'issuing_country' => 'Narnia',
        ]));

        $response->assertSessionHasErrors([
            'country' => 'Choose your country of residence from the list.',
            'issuing_country' => 'Choose the issuing country from the list.',
        ]);
        $this->assertDatabaseCount('users', 0);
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
        $this->assertNotNull($check->date_of_birth);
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

    public function test_the_prefilled_check_can_be_submitted_from_verification(): void
    {
        $this->post(route('register.store'), $this->registrationDetails())->assertRedirect(route('verification.notice'));
        $user = User::query()->where('email', 'ada@emeraldmint.test')->firstOrFail();
        $user->markEmailAsVerified();
        $user->acceptCurrentTerms();

        $page = $this->actingAs($user)->get(route('desk.identity'));
        $page->assertOk();
        $page->assertSee('Ada Grace Okafor');
        $page->assertSee('A12345678');

        $this->actingAs($user)->post(route('desk.identity.update'), [
            'legal_name' => 'Ada Grace Okafor',
            'country' => 'United States',
            'date_of_birth' => '1990-04-02',
        ])->assertRedirect(route('desk.identity'));

        $check = $user->identityCheck()->firstOrFail();
        $this->assertSame(IdentityStatus::Submitted, $check->status);
        $this->assertSame('A12345678', $check->document_number);
        $this->assertNotNull($check->document_path);
    }

    public function test_only_reviewing_staff_can_open_the_uploaded_document_and_each_view_is_audited(): void
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'document_file' => UploadedFile::fake()->createWithContent('id.pdf', '%PDF-1.4 ID'),
        ]));
        $customer = User::query()->where('email', 'ada@emeraldmint.test')->firstOrFail();
        $customer->markEmailAsVerified();
        $customer->acceptCurrentTerms();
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
}
