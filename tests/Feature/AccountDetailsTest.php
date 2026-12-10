<?php

namespace Tests\Feature;

use App\AccountDetailStatus;
use App\ApplicationStatus;
use App\IdentityStatus;
use App\Models\AccountDetail;
use App\Models\IdentityCheck;
use App\Models\User;
use App\Services\AccountDetails\AccountDetailsIssuer;
use App\Services\AccountDetails\AccountDetailsProvider;
use App\Services\AccountDetails\LeadBankAccountDetailsProvider;
use App\Services\AccountDetails\SandboxAccountDetailsProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_details_are_issued_once_the_application_and_identity_are_both_approved(): void
    {
        [$customer, $check] = $this->submittedCustomer();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->post(route('operations.applications.approve', $customer->accountApplication));
        $this->assertNull($customer->accountDetail()->first());

        $this->actingAs($staff)->post(route('operations.identity.accept', $check));

        $detail = $customer->accountDetail()->firstOrFail();
        $this->assertSame(AccountDetailStatus::Active, $detail->status);
        $this->assertSame(AccountDetail::SANDBOX, $detail->provider);
        $this->assertSame('Ada Grace Okafor', $detail->account_holder_name);
        $this->assertSame(SandboxAccountDetailsProvider::ROUTING_NUMBER, $detail->ach_routing_number);
        $this->assertSame(SandboxAccountDetailsProvider::ROUTING_NUMBER, $detail->wire_routing_number);
        $this->assertSame(SandboxAccountDetailsProvider::SWIFT_CODE, $detail->swift_code);
        $this->assertStringStartsWith('TEST', (string) $detail->account_number);
        $this->assertSame(substr((string) $detail->account_number, -4), $detail->account_number_last4);
        $this->assertNotSame($detail->account_number, DB::table('account_details')->value('account_number'));
    }

    public function test_the_order_of_approvals_does_not_matter(): void
    {
        [$customer, $check] = $this->submittedCustomer();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->post(route('operations.identity.accept', $check));
        $this->assertNull($customer->accountDetail()->first());

        $this->actingAs($staff)->post(route('operations.applications.approve', $customer->accountApplication));

        $this->assertTrue($customer->accountDetail()->firstOrFail()->isActive());
    }

    public function test_a_declined_application_gets_no_details(): void
    {
        [$customer, $check] = $this->submittedCustomer();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->post(route('operations.identity.accept', $check));
        $this->actingAs($staff)->post(route('operations.applications.decline', $customer->accountApplication));

        $this->assertDatabaseCount('account_details', 0);
    }

    public function test_the_sandbox_never_issues_numbers_in_production(): void
    {
        $this->app->instance(AccountDetailsProvider::class, new SandboxAccountDetailsProvider(isProduction: true));
        $customer = $this->approvedCustomer();

        $detail = app(AccountDetailsIssuer::class)->issueIfEligible($customer);

        $this->assertNotNull($detail);
        $this->assertSame(AccountDetailStatus::Pending, $detail->status);
        $this->assertNull($detail->account_number);
        $this->assertNull($detail->ach_routing_number);
    }

    public function test_lead_bank_requests_stay_pending_until_its_api_is_connected(): void
    {
        config(['services.account_details.driver' => 'lead_bank']);
        $this->assertInstanceOf(LeadBankAccountDetailsProvider::class, app(AccountDetailsProvider::class));
        $customer = $this->approvedCustomer();

        $detail = app(AccountDetailsIssuer::class)->issueIfEligible($customer);

        $this->assertSame('lead_bank', $detail?->provider);
        $this->assertSame(AccountDetailStatus::Pending, $detail?->status);
        $this->assertNull($detail?->account_number);

        $page = $this->actingAs($customer)->get(route('desk.account-details'));
        $page->assertOk();
        $page->assertSee('Your account details are being issued');
        $page->assertDontSee('Lead Bank');
    }

    public function test_the_desk_page_shows_sandbox_details_with_a_warning(): void
    {
        $customer = $this->approvedCustomer();

        $page = $this->actingAs($customer)->get(route('desk.account-details'));

        $detail = $customer->accountDetail()->firstOrFail();
        $page->assertOk();
        $page->assertSee('Sandbox — not valid for real payments');
        $page->assertSee((string) $detail->account_number);
        $page->assertSee('ACH routing number');
        $page->assertSee('SWIFT / BIC (international)');
    }

    public function test_the_desk_page_explains_the_remaining_steps_before_approval(): void
    {
        [$customer] = $this->submittedCustomer();

        $page = $this->actingAs($customer)->get(route('desk.account-details'));

        $page->assertOk();
        $page->assertSee('Your account is being opened');
        $page->assertSee('Pending approval');
        $page->assertSeeInOrder(['Application submitted', 'Email confirmed', 'Identity verified', 'Application approved', 'Account details issued']);
        $page->assertSee('Your account details will appear here');
        $page->assertSee('Available after approval');
        $page->assertSee($customer->name);
        $page->assertDontSee('Lead Bank');
        $this->assertDatabaseCount('account_details', 0);
    }

    public function test_guests_cannot_see_account_details(): void
    {
        $this->get(route('desk.account-details'))->assertRedirect(route('login'));
    }

    /**
     * @return array{0: User, 1: IdentityCheck}
     */
    private function submittedCustomer(): array
    {
        $customer = User::factory()->create([
            'name' => 'Ada Grace Okafor',
            'first_name' => 'Ada',
            'middle_name' => 'Grace',
            'last_name' => 'Okafor',
        ]);
        $customer->accountApplication()->create(['status' => ApplicationStatus::Pending]);
        $check = $customer->identityCheck()->create([
            'status' => IdentityStatus::Submitted,
            'legal_name' => 'Ada Grace Okafor',
            'country' => 'United States',
            'date_of_birth' => '1990-04-02',
        ]);

        return [$customer, $check];
    }

    private function approvedCustomer(): User
    {
        [$customer, $check] = $this->submittedCustomer();
        $customer->accountApplication->forceFill(['status' => ApplicationStatus::Approved])->save();
        $check->forceFill(['status' => IdentityStatus::Accepted])->save();

        return $customer->fresh();
    }
}
