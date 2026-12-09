<?php

namespace Tests\Feature;

use App\ApplicationStatus;
use App\CorporateEntity;
use App\IdentityStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdentityCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_personal_check_requires_a_date_of_birth_and_can_clear_the_sample_book(): void
    {
        $customer = $this->register('ada@emeraldmint.test', 'personal');
        $staff = User::factory()->staff()->create(['name' => 'Mina Operations']);

        $missing = $this->actingAs($customer)->from(route('desk.identity'))->post(route('desk.identity.update'), [
            'legal_name' => 'Ada Treasury',
            'country' => 'Portugal',
        ]);
        $missing->assertRedirect(route('desk.identity'));
        $missing->assertSessionHasErrors(['date_of_birth' => 'Enter the date of birth.']);

        $this->actingAs($customer)->post(route('desk.identity.update'), [
            'legal_name' => 'Ada Treasury',
            'country' => 'Portugal',
            'date_of_birth' => '1990-04-02',
        ])->assertRedirect(route('desk.identity'));

        $operations = $this->actingAs($staff)->get(route('operations'));
        $operations->assertOk();
        $operations->assertSee('Ada Treasury');
        $operations->assertSee('Born Apr 2, 1990');
        $operations->assertSee('Portugal');

        $check = $customer->identityCheck()->first();
        $this->assertNotNull($check);

        $blocked = $this->actingAs($customer)->from(route('desk'))->post(route('desk.live'));
        $blocked->assertRedirect(route('desk'));
        $blocked->assertSessionHasErrors([
            'live' => 'Staff have to approve your account application before this book can leave the sample preview.',
        ]);

        $this->actingAs($staff)->post(route('operations.applications.approve', $customer->accountApplication))->assertRedirect(route('operations'));

        $needsIdentity = $this->actingAs($customer->fresh())->from(route('desk'))->post(route('desk.live'));
        $needsIdentity->assertRedirect(route('desk'));
        $needsIdentity->assertSessionHasErrors([
            'live' => 'Staff have to accept your identity check before this book can leave the sample preview.',
        ]);

        $this->actingAs($staff)->post(route('operations.identity.accept', $check))->assertRedirect(route('operations'));

        $this->actingAs($customer->fresh())->post(route('desk.live'))->assertRedirect(route('desk'));

        $desk = $this->actingAs($customer->fresh())->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee('This book has left the sample preview.');
        $this->assertNotNull($customer->fresh()?->live_cleared_at);
        $this->assertSame(IdentityStatus::Accepted, $check->fresh()?->status);

        $again = $this->actingAs($customer->fresh())->from(route('desk'))->post(route('desk.live'));
        $again->assertRedirect(route('desk'));
        $again->assertSessionHasErrors(['live' => 'This book has already left the sample preview.']);
    }

    public function test_a_company_check_requires_an_owner(): void
    {
        $customer = $this->register('treasury@emeraldmint.test', 'business');
        $staff = User::factory()->staff()->create();

        $missing = $this->actingAs($customer)->from(route('desk.identity'))->post(route('desk.identity.update'), [
            'legal_name' => 'Emerald Treasury Ltd',
            'country' => 'Ireland',
            'registration_number' => 'IE-44021',
            'owners' => [
                ['name' => '', 'role' => ''],
            ],
        ]);
        $missing->assertRedirect(route('desk.identity'));
        $missing->assertSessionHasErrors(['owners' => 'Name at least one owner.']);

        $this->actingAs($customer)->post(route('desk.identity.update'), [
            'legal_name' => 'Emerald Treasury Ltd',
            'country' => 'Ireland',
            'registration_number' => 'IE-44021',
            'owners' => [
                ['name' => 'Ada Owner', 'role' => 'Director'],
            ],
        ])->assertRedirect(route('desk.identity'));

        $operations = $this->actingAs($staff)->get(route('operations'));
        $operations->assertOk();
        $operations->assertSee('Ada Owner, Director');
        $operations->assertSee('IE-44021');
    }

    public function test_staff_can_ask_for_a_correction_and_the_customer_can_resubmit(): void
    {
        $customer = $this->register('ada@emeraldmint.test', 'personal');
        $staff = User::factory()->staff()->create();
        $this->submitPersonal($customer);
        $check = $customer->identityCheck()->first();

        $this->actingAs($staff)->post(route('operations.identity.question', $check), [
            'note' => 'Use the name on your passport.',
        ])->assertRedirect(route('operations'));

        $page = $this->actingAs($customer)->get(route('desk.identity'));
        $page->assertOk();
        $page->assertSee('Use the name on your passport.');
        $page->assertSee('Submit for review');

        $this->actingAs($customer)->post(route('desk.identity.update'), [
            'legal_name' => 'Ada Passport',
            'country' => 'Portugal',
            'date_of_birth' => '1990-04-02',
        ])->assertRedirect(route('desk.identity'));

        $this->assertSame(IdentityStatus::Submitted, $check->fresh()?->status);
        $this->assertSame('Ada Passport', $check->fresh()?->legal_name);
    }

    public function test_staff_cannot_review_their_own_identity_check(): void
    {
        $staff = User::factory()->staff()->create([
            'entity' => CorporateEntity::Personal,
        ]);
        $check = $staff->identityCheck()->create([
            'status' => IdentityStatus::Submitted,
            'legal_name' => 'Mina Operations',
            'country' => 'Portugal',
            'date_of_birth' => '1988-01-01',
        ]);

        $response = $this->actingAs($staff)->from(route('operations'))->post(route('operations.identity.accept', $check));

        $response->assertRedirect(route('operations'));
        $response->assertSessionHasErrors(['identity' => 'Another staff member has to review your identity check.']);
        $this->assertSame(IdentityStatus::Submitted, $check->fresh()?->status);
    }

    public function test_a_guest_and_a_customer_cannot_review_an_identity_check(): void
    {
        $customer = $this->register('ada@emeraldmint.test', 'personal');
        $this->submitPersonal($customer);
        $check = $customer->identityCheck()->first();

        $this->actingAs($customer)->post(route('operations.identity.accept', $check))->assertForbidden();
        auth()->logout();
        $this->get(route('desk.identity'))->assertRedirect(route('login'));
    }

    public function test_an_accepted_check_still_needs_an_approved_application(): void
    {
        $customer = $this->register('ada@emeraldmint.test', 'personal');
        $staff = User::factory()->staff()->create();
        $this->submitPersonal($customer);
        $check = $customer->identityCheck()->first();
        $this->actingAs($staff)->post(route('operations.identity.accept', $check));

        $response = $this->actingAs($customer->fresh())->from(route('desk'))->post(route('desk.live'));

        $response->assertRedirect(route('desk'));
        $response->assertSessionHasErrors([
            'live' => 'Staff have to approve your account application before this book can leave the sample preview.',
        ]);
        $this->assertNull($customer->fresh()?->live_cleared_at);
        $this->assertSame(ApplicationStatus::Pending, $customer->accountApplication?->status);
    }

    public function test_full_verification_records_document_and_biometric_liveness_check(): void
    {
        $customer = $this->register('biometric@emeraldmint.test', 'personal');

        $this->actingAs($customer)->post(route('desk.identity.update'), [
            'legal_name' => 'Elena Vance',
            'country' => 'United States',
            'date_of_birth' => '1992-08-14',
            'address_line' => '240 Greenwich Street',
            'city' => 'New York',
            'postal_code' => '10007',
            'document_type' => 'passport',
            'document_number' => 'P94820144',
            'issuing_country' => 'United States',
            'liveness_verified' => '1',
            'liveness_reference' => 'BIO-884192AX',
        ])->assertRedirect(route('desk.identity'));

        $check = $customer->identityCheck()->firstOrFail();
        $this->assertSame('passport', $check->document_type);
        $this->assertSame('P94820144', $check->document_number);
        $this->assertSame('240 Greenwich Street', $check->address_line);
        $this->assertTrue($check->liveness_verified);
        $this->assertSame('BIO-884192AX', $check->liveness_reference);
        $this->assertNotNull($check->liveness_verified_at);
    }

    private function register(string $email, string $entity): User
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'email' => $email,
            'password' => 'preview-pass',
            'password_confirmation' => 'preview-pass',
            'entity' => $entity,
        ]))->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', $email)->first();
        $this->assertInstanceOf(User::class, $user);
        $user->markEmailAsVerified();
        $user->acceptCurrentTerms();

        return $user;
    }

    private function submitPersonal(User $customer): void
    {
        $this->actingAs($customer)->post(route('desk.identity.update'), [
            'legal_name' => 'Ada Treasury',
            'country' => 'Portugal',
            'date_of_birth' => '1990-04-02',
        ])->assertRedirect(route('desk.identity'));
    }
}
