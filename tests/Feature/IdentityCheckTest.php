<?php

namespace Tests\Feature;

use App\ApplicationStatus;
use App\CorporateEntity;
use App\IdentityStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IdentityCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_personal_check_requires_a_date_of_birth_and_can_clear_the_sample_book(): void
    {
        $customer = $this->register('ada@emeraldmint.test', 'personal');
        $staff = User::factory()->staff()->create(['name' => 'Mina Operations']);

        $missing = $this->actingAs($customer)->from(route('desk.identity'))->post(route('desk.identity.update'), $this->identityDetails([
            'legal_name' => 'Ada Treasury',
            'country' => 'Portugal',
            'date_of_birth' => '',
        ]));
        $missing->assertRedirect(route('desk.identity'));
        $missing->assertSessionHasErrors(['date_of_birth' => 'Enter the date of birth.']);

        $this->actingAs($customer)->post(route('desk.identity.update'), $this->identityDetails([
            'legal_name' => 'Ada Treasury',
            'country' => 'Portugal',
        ]))->assertRedirect(route('desk.identity'));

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

        $missing = $this->actingAs($customer)->from(route('desk.identity'))->post(route('desk.identity.update'), $this->identityDetails([
            'legal_name' => 'Emerald Treasury Ltd',
            'country' => 'Ireland',
            'registration_number' => 'IE-44021',
            'owners' => [
                ['name' => '', 'role' => ''],
            ],
        ]));
        $missing->assertRedirect(route('desk.identity'));
        $missing->assertSessionHasErrors(['owners' => 'Name at least one owner.']);

        $this->actingAs($customer)->post(route('desk.identity.update'), $this->identityDetails([
            'legal_name' => 'Emerald Treasury Ltd',
            'country' => 'Ireland',
            'registration_number' => 'IE-44021',
            'owners' => [
                ['name' => 'Ada Owner', 'role' => 'Director'],
            ],
        ]))->assertRedirect(route('desk.identity'));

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

        $this->actingAs($customer)->post(route('desk.identity.update'), $this->identityDetails([
            'legal_name' => 'Ada Passport',
            'country' => 'Portugal',
        ]))->assertRedirect(route('desk.identity'));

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

    public function test_a_live_selfie_is_stored_encrypted_and_the_browser_cannot_claim_a_biometric_pass(): void
    {
        $customer = $this->register('selfie@emeraldmint.test', 'personal');

        $this->actingAs($customer)->post(route('desk.identity.update'), $this->identityDetails([
            'legal_name' => 'Elena Vance',
            'document_number' => 'P94820144',
            'liveness_verified' => '1',
            'liveness_reference' => 'BIO-884192AX',
        ]))->assertRedirect(route('desk.identity'));

        $check = $customer->identityCheck()->firstOrFail();
        $this->assertSame('P94820144', $check->document_number);
        $this->assertNotNull($check->selfie_path);
        $this->assertNotNull($check->selfie_captured_at);
        $this->assertStringStartsWith('identity-selfies/'.$customer->id.'/', $check->selfie_path);
        $this->assertNotSame(UploadedFile::fake()->image('selfie.jpg', 640, 480)->get(), Storage::disk('local')->get($check->selfie_path));
        $this->assertFalse($check->liveness_verified);
        $this->assertNull($check->liveness_reference);
        $this->assertArrayNotHasKey('selfie_path', $check->toArray());

        $staff = User::factory()->staff()->create();
        $this->actingAs($staff)->get(route('operations.identity.selfie', $check))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($customer)->get(route('operations.identity.selfie', $check))->assertForbidden();
    }

    public function test_the_selfie_is_required_until_one_is_on_file(): void
    {
        $customer = $this->register('noselfie@emeraldmint.test', 'personal');

        $this->actingAs($customer)
            ->post(route('desk.identity.update'), $this->identityDetails(['selfie_file' => null]))
            ->assertSessionHasErrors(['selfie_file' => 'Take a selfie so we can match you to your ID.']);
    }

    public function test_staff_approval_opens_the_account_without_the_customer_pressing_anything(): void
    {
        $customer = $this->register('ada@emeraldmint.test', 'personal');
        $staff = User::factory()->staff()->create();
        $this->submitPersonal($customer);
        $check = $customer->identityCheck()->first();

        $this->actingAs($staff)->post(route('operations.identity.accept', $check));
        $this->assertNull($customer->fresh()?->live_cleared_at);
        $this->actingAs($customer->fresh())->get(route('desk.payments'))
            ->assertSee('You can send wires and ACH once your account is open.');

        $this->actingAs($staff)->post(route('operations.applications.approve', $customer->accountApplication));
        $this->assertNotNull($customer->fresh()?->live_cleared_at);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $customer->id, 'data' => json_encode([
            'title' => 'Your account is open',
            'body' => 'Staff approved your application and verified your identity. Transfers, wires, ACH and cards are now available.',
        ])]);

        $this->actingAs($customer->fresh())->get(route('desk'))
            ->assertDontSee('Activate live account')
            ->assertDontSee('Pending clearance');
        $this->actingAs($customer->fresh())->get(route('desk.payments'))
            ->assertDontSee('once your account is open');
    }

    public function test_a_frozen_account_opens_when_staff_unfreeze_it(): void
    {
        $customer = $this->register('ada@emeraldmint.test', 'personal');
        $staff = User::factory()->staff()->create();
        $this->submitPersonal($customer);
        $customer->forceFill(['frozen_at' => now()])->save();

        $this->actingAs($staff)->post(route('operations.identity.accept', $customer->identityCheck()->first()));
        $this->actingAs($staff)->post(route('operations.applications.approve', $customer->accountApplication));
        $this->assertNull($customer->fresh()?->live_cleared_at);

        $this->actingAs($staff)->post(route('operations.accounts.unfreeze', $customer));
        $this->assertNotNull($customer->fresh()?->live_cleared_at);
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
        $user->identityCheck()->firstOrFail()->update(['status' => IdentityStatus::NeedsInformation]);

        return $user;
    }

    private function submitPersonal(User $customer): void
    {
        $this->actingAs($customer)->post(route('desk.identity.update'), $this->identityDetails([
            'legal_name' => 'Ada Treasury',
            'country' => 'Portugal',
        ]))->assertRedirect(route('desk.identity'));
    }
}
