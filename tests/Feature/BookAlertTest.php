<?php

namespace Tests\Feature;

use App\CorporateEntity;
use App\Models\User;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_sign_in_leaves_an_alert(): void
    {
        $user = User::factory()->create([
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => CorporateEntity::Treasury,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => 'treasury',
        ]);

        $response->assertRedirect(route('desk'));

        $desk = $this->actingAs($user)->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee('You have 1 unread alert.');

        $alerts = $this->actingAs($user)->get(route('desk.alerts'));
        $alerts->assertOk();
        $alerts->assertSee('Sign-in');
        $alerts->assertSee('You signed in to the preview book.');
        $alerts->assertSee('Mark read');
    }

    public function test_a_failed_sign_in_leaves_no_alert(): void
    {
        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => 'treasury',
        ]);

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_a_conversion_and_a_small_move_leave_alerts(): void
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
        $user = $this->openBook('Ada Treasury');

        $this->actingAs($user)->postJson(route('convert.store'), [
            'amount' => '1000',
            'from' => 'USD',
            'to' => 'EUR',
        ])->assertOk();
        $this->actingAs($user)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'payroll',
            'amount' => '500',
        ])->assertRedirect(route('desk'));

        $alerts = $this->actingAs($user)->get(route('desk.alerts'));
        $alerts->assertOk();
        $alerts->assertSee('Conversion');
        $alerts->assertSee('Conversion of 1,000.00 USD to 920.00 EUR is recorded.');
        $alerts->assertSee('Dollar move');
        $alerts->assertSee('Moved 500.00 USD from Operating to Payroll.');
    }

    public function test_a_large_move_alerts_a_colleague_until_it_is_decided(): void
    {
        $requester = $this->openBook('Ada Treasury');
        $colleague = User::factory()->create([
            'name' => 'Bea Treasury',
            'entity' => CorporateEntity::Treasury,
        ]);

        $this->actingAs($requester)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'reserve',
            'amount' => '5000',
        ])->assertRedirect(route('desk'));

        $waiting = $this->actingAs($requester)->get(route('desk.alerts'));
        $waiting->assertOk();
        $waiting->assertSee('Your move of 5,000.00 USD from Operating to Reserve is waiting for a second person.');
        $waiting->assertDontSee('Moved 5,000.00 USD from Operating to Reserve.');

        $needed = $this->actingAs($colleague)->get(route('desk.alerts'));
        $needed->assertOk();
        $needed->assertSee('Ada Treasury asked to move 5,000.00 USD from Operating to Reserve.');

        $approval = $requester->transferApprovals()->first();
        $this->actingAs($colleague)->post(route('desk.approvals.approve', $approval))->assertRedirect(route('desk'));

        $settled = $this->actingAs($requester)->get(route('desk.alerts'));
        $settled->assertSee('Moved 5,000.00 USD from Operating to Reserve.');

        $approved = $this->actingAs($colleague)->get(route('desk.alerts'));
        $approved->assertSee('You approved 5,000.00 USD from Operating to Reserve for Ada Treasury.');
    }

    public function test_a_declined_move_alerts_the_requester(): void
    {
        $requester = $this->openBook('Ada Treasury');
        $colleague = User::factory()->create([
            'name' => 'Bea Treasury',
            'entity' => CorporateEntity::Treasury,
        ]);
        $this->actingAs($requester)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'reserve',
            'amount' => '5000',
        ]);
        $approval = $requester->transferApprovals()->first();

        $this->actingAs($colleague)->post(route('desk.approvals.decline', $approval))->assertRedirect(route('desk'));

        $alerts = $this->actingAs($requester)->get(route('desk.alerts'));
        $alerts->assertOk();
        $alerts->assertSee('Bea Treasury declined 5,000.00 USD from Operating to Reserve. The book is unchanged.');
    }

    public function test_marking_alerts_read_clears_the_unread_count(): void
    {
        $user = User::factory()->create([
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => CorporateEntity::Treasury,
        ]);
        $this->post(route('login.store'), [
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => 'treasury',
        ]);
        $alert = $user->notifications()->first();
        $this->assertNotNull($alert);

        $this->actingAs($user)->post(route('desk.alerts.update', $alert))->assertRedirect(route('desk.alerts'));

        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
        $page = $this->actingAs($user)->get(route('desk.alerts'));
        $page->assertDontSee('Mark read');
        $page->assertDontSee('Mark all read');
    }

    public function test_another_person_cannot_read_someone_elses_alert(): void
    {
        $owner = User::factory()->create([
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => CorporateEntity::Treasury,
        ]);
        $other = User::factory()->create(['entity' => CorporateEntity::Personal]);
        $this->post(route('login.store'), [
            'email' => 'ada@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => 'treasury',
        ]);
        $alert = $owner->notifications()->first();
        $this->assertNotNull($alert);

        $this->actingAs($other)->post(route('desk.alerts.update', $alert))->assertNotFound();
        $this->assertNull($owner->notifications()->first()?->read_at);
    }

    public function test_a_guest_is_sent_to_sign_in_for_alerts(): void
    {
        $this->get(route('desk.alerts'))->assertRedirect(route('login'));
    }

    private function openBook(string $name): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'entity' => CorporateEntity::Treasury,
        ]);
        app(PreviewLedger::class)->open($user);

        return $user;
    }
}
