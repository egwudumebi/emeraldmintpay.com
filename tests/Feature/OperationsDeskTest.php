<?php

namespace Tests\Feature;

use App\ApplicationStatus;
use App\IdentityStatus;
use App\Models\User;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OperationsDeskTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_an_account_files_an_application_for_staff(): void
    {
        $customer = $this->registerCustomer();
        $staff = User::factory()->staff()->create(['name' => 'Mina Operations']);

        $desk = $this->actingAs($customer)->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee('Your account application is waiting for staff review.');
        $desk->assertDontSee(route('operations'), false);

        $operations = $this->actingAs($staff)->get(route('operations'));
        $operations->assertOk();
        $operations->assertSee('ada@emeraldmint.test');
        $operations->assertSee('Approve');
        $operations->assertSee(route('operations'), false);

        $this->actingAs($staff)
            ->post(route('operations.applications.approve', $customer->accountApplication))
            ->assertRedirect(route('operations'));
        $repeat = $this->actingAs($staff)
            ->from(route('operations'))
            ->post(route('operations.applications.approve', $customer->accountApplication));
        $repeat->assertRedirect(route('operations'));
        $repeat->assertSessionHasErrors(['application' => 'That application has already been reviewed.']);

        $this->assertDatabaseHas('account_applications', [
            'user_id' => $customer->id,
            'status' => ApplicationStatus::Approved->value,
            'reviewer_id' => $staff->id,
        ]);
        $alerts = $this->actingAs($customer)->get(route('desk.alerts'));
        $alerts->assertSee('Staff accepted your account application.');
    }

    public function test_a_customer_and_a_guest_cannot_open_operations(): void
    {
        $customer = $this->registerCustomer();

        $this->actingAs($customer)->get(route('operations'))->assertForbidden();
        $this->actingAs($customer)->get(route('operations.users'))->assertForbidden();
        $this->actingAs($customer)->get(route('operations.transactions'))->assertForbidden();
        $this->actingAs($customer)->get(route('operations.cryptos'))->assertForbidden();
        $this->actingAs($customer)->get(route('operations.credit'))->assertForbidden();
        $this->actingAs($customer)->get(route('operations.fees'))->assertForbidden();

        auth()->logout();
        $this->get(route('operations'))->assertRedirect(route('login'));
    }

    public function test_staff_can_view_all_dedicated_operations_subpages(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('operations'))->assertOk()->assertSee('Platform Management Console');
        $this->actingAs($staff)->get(route('operations.users'))->assertOk()->assertSee('Registered Accounts');
        $this->actingAs($staff)->get(route('operations.transactions'))->assertOk()->assertSee('Platform Transactions');
        $this->actingAs($staff)->get(route('operations.cryptos'))->assertOk()->assertSee('Platform Treasury Address Pool');
        $this->actingAs($staff)->get(route('operations.credit'))->assertOk()->assertSee('Credit Customer Account');
        $this->actingAs($staff)->get(route('operations.fees'))->assertOk()->assertSee('Customizable Crypto Network Fees');
    }

    public function test_staff_cannot_review_their_own_application(): void
    {
        $staff = User::factory()->staff()->create();
        $application = $staff->accountApplication()->create([
            'status' => ApplicationStatus::Pending,
        ]);

        $response = $this->actingAs($staff)->from(route('operations'))->post(route('operations.applications.approve', $application));

        $response->assertRedirect(route('operations'));
        $response->assertSessionHasErrors(['application' => 'Another staff member has to review your application.']);
        $this->assertSame(ApplicationStatus::Pending, $application->fresh()?->status);
    }

    public function test_freezing_a_book_pauses_moves_until_it_is_reopened(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.coinbase.com/v2/exchange-rates*' => Http::response([
                'data' => [
                    'currency' => 'USD',
                    'rates' => [
                        'USD' => '1',
                        'EUR' => '0.92',
                        'GBP' => '0.78',
                        'BTC' => '0.000015',
                        'ETH' => '0.00031',
                        'USDC' => '1',
                    ],
                ],
            ]),
        ]);
        $customer = $this->registerCustomer();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->post(route('operations.accounts.freeze', $customer))->assertRedirect(route('operations'));
        $customer->refresh();

        $desk = $this->actingAs($customer)->get(route('desk'));
        $desk->assertSee('This preview book is frozen.');

        $move = $this->actingAs($customer)->from(route('desk'))->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'payroll',
            'amount' => '100',
        ]);
        $move->assertRedirect(route('desk'));
        $move->assertSessionHasErrors(['amount' => 'This preview book is frozen.']);

        $conversion = $this->actingAs($customer)->postJson(route('convert.store'), [
            'amount' => '10',
            'from' => 'USD',
            'to' => 'EUR',
        ]);
        $conversion->assertStatus(422);
        $conversion->assertJsonPath('message', 'This preview book is frozen.');

        $this->actingAs($staff)->post(route('operations.accounts.unfreeze', $customer))->assertRedirect(route('operations'));
        $customer->refresh();
        $this->actingAs($customer)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'payroll',
            'amount' => '100',
        ])->assertRedirect(route('desk'));
        $this->assertSame(0, bccomp($this->amount($customer, 'operating'), '14900', 8));
    }

    public function test_staff_can_correct_a_ledger_line_once(): void
    {
        $customer = $this->registerCustomer();
        $staff = User::factory()->staff()->create();
        $this->actingAs($customer)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'reserve',
            'amount' => '100',
        ])->assertRedirect(route('desk'));
        $entry = $customer->ledgerEntries()->first();
        $this->assertNotNull($entry);

        $this->actingAs($staff)->post(route('operations.entries.reverse', $entry))->assertRedirect(route('operations'));

        $this->assertSame(0, bccomp($this->amount($customer, 'operating'), '15000', 8));
        $this->assertSame(0, bccomp($this->amount($customer, 'reserve'), '8000', 8));
        $this->assertDatabaseHas('ledger_entries', [
            'user_id' => $customer->id,
            'kind' => 'correction',
            'reversal_of_id' => $entry->id,
        ]);

        $again = $this->actingAs($staff)->from(route('operations'))->post(route('operations.entries.reverse', $entry));
        $again->assertRedirect(route('operations'));
        $again->assertSessionHasErrors(['entry' => 'That ledger line has already been corrected.']);

        $alerts = $this->actingAs($customer)->get(route('desk.alerts'));
        $alerts->assertSee('Staff corrected a ledger line.');
        $alerts->assertSee('100.00 USD from Reserve to Operating');

        $this->actingAs($customer)->post(route('operations.entries.reverse', $entry))->assertForbidden();
    }

    public function test_a_correction_stops_when_the_balance_was_spent(): void
    {
        $customer = $this->registerCustomer();
        $staff = User::factory()->staff()->create();
        $this->actingAs($customer)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'payroll',
            'amount' => '500',
        ]);
        $entry = $customer->ledgerEntries()->first();
        $this->actingAs($customer)->post(route('desk.transfer'), [
            'from' => 'payroll',
            'to' => 'reserve',
            'amount' => '2500',
        ])->assertRedirect(route('desk'));

        $response = $this->actingAs($staff)->from(route('operations'))->post(route('operations.entries.reverse', $entry));

        $response->assertRedirect(route('operations'));
        $response->assertSessionHasErrors(['entry' => 'The preview book does not have enough USD to correct that line.']);
        $this->assertSame(0, bccomp($this->amount($customer, 'payroll'), '0', 8));
    }

    public function test_staff_can_manually_credit_a_customer_account(): void
    {
        $customer = $this->registerCustomer();
        $staff = User::factory()->staff()->create();

        $initialOperating = (float) $this->amount($customer, 'operating');

        $response = $this->actingAs($staff)->post(route('operations.accounts.credit', $customer), [
            'currency' => 'USD',
            'amount' => '5000.00',
            'bucket' => 'operating',
            'note' => 'Manual bonus allocation',
        ]);

        $response->assertRedirect(route('operations'));
        $response->assertSessionHas('status', 'Successfully credited 5000.00 USD to '.$customer->name.'.');

        $this->assertSame(0, bccomp($this->amount($customer, 'operating'), (string) ($initialOperating + 5000), 2));
        $this->assertDatabaseHas('ledger_entries', [
            'user_id' => $customer->id,
            'kind' => 'credit',
            'to_currency' => 'USD',
            'to_bucket' => 'operating',
            'to_amount' => '5000.00000000',
        ]);

        $this->actingAs($customer)->post(route('operations.accounts.credit', $customer), [
            'currency' => 'USD',
            'amount' => '100',
        ])->assertForbidden();
    }

    public function test_staff_review_a_customer_from_the_user_directory_without_seeing_the_full_tax_id(): void
    {
        $customer = $this->registerCustomer();
        $staff = User::factory()->staff()->create();

        $directory = $this->actingAs($staff)->get(route('operations.users'));
        $directory->assertOk();
        $directory->assertSee('Registered Accounts');
        $directory->assertSee('Needs review');
        $directory->assertSee(route('operations.users', ['user' => $customer->id]), false);

        $panel = $this->actingAs($staff)->get(route('operations.users', ['user' => $customer->id]));
        $panel->assertOk();
        $panel->assertSee('Account application');
        $panel->assertSee('Approve application');
        $panel->assertSee('Verify identity');
        $panel->assertSee('•••-••-6789');
        $panel->assertDontSee('123-45-6789');

        $this->actingAs($staff)->get(route('operations'))->assertDontSee('123-45-6789');
    }

    public function test_decisions_taken_in_the_user_directory_return_to_the_same_person(): void
    {
        $customer = $this->registerCustomer();
        $staff = User::factory()->staff()->create();
        $back = route('operations.users', ['user' => $customer->id]);

        $this->actingAs($staff)
            ->post(route('operations.identity.question', $customer->identityCheck), ['note' => 'Please upload a photo of your driver license.', 'return_to' => 'users'])
            ->assertRedirect($back);
        $this->assertSame(IdentityStatus::NeedsInformation, $customer->identityCheck->fresh()->status);
        $this->assertSame('Please upload a photo of your driver license.', $customer->identityCheck->fresh()->staff_note);

        $this->actingAs($staff)
            ->post(route('operations.applications.approve', $customer->accountApplication), ['return_to' => 'users'])
            ->assertRedirect($back);
        $this->assertSame(ApplicationStatus::Approved, $customer->accountApplication->fresh()->status);

        $this->actingAs($staff)
            ->post(route('operations.accounts.freeze', $customer), ['return_to' => 'users'])
            ->assertRedirect($back);

        $this->actingAs($staff)->get($back)->assertSee('Unfreeze account');
    }

    private function registerCustomer(): User
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'password_confirmation' => 'preview-pass',
            'entity' => 'business',
        ]))->assertRedirect(route('verification.notice'));

        $customer = User::query()->where('email', 'ada@emeraldmint.test')->first();
        $this->assertInstanceOf(User::class, $customer);
        $customer->markEmailAsVerified();
        $customer->holdings()->delete();
        app(PreviewLedger::class)->open($customer);
        $customer->acceptCurrentTerms();

        return $customer;
    }

    private function amount(User $user, string $bucket): string
    {
        return (string) $user->holdings()->where('bucket', $bucket)->value('amount');
    }
}
