<?php

namespace Tests\Feature;

use App\CorporateEntity;
use App\Models\User;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BookHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_search_finds_a_move_and_hides_the_rest(): void
    {
        $this->fakeCoinbaseBook();
        $user = $this->openBook();
        $this->move($user, '500', 'payroll');
        $this->actingAs($user)->postJson(route('convert.store'), [
            'amount' => '1000',
            'from' => 'USD',
            'to' => 'EUR',
        ])->assertOk();

        $payroll = $this->actingAs($user)->get(route('desk.activity', ['q' => 'payroll']));
        $payroll->assertOk();
        $payroll->assertSee('500.00 USD from Operating to Payroll');
        $payroll->assertDontSee('920.00 EUR');

        $euros = $this->actingAs($user)->get(route('desk.activity', ['q' => 'eur']));
        $euros->assertOk();
        $euros->assertSee('920.00 EUR');
        $euros->assertDontSee('Payroll');

        $transfers = $this->actingAs($user)->get(route('desk.activity', ['kind' => 'transfer']));
        $transfers->assertOk();
        $transfers->assertSee('Payroll');
        $transfers->assertDontSee('920.00 EUR');

        $amount = $this->actingAs($user)->get(route('desk.activity', ['q' => '500']));
        $amount->assertOk();
        $amount->assertSee('500.00 USD from Operating to Payroll');
        $amount->assertDontSee('920.00 EUR');

        $empty = $this->actingAs($user)->get(route('desk.activity', ['q' => 'zzzz']));
        $empty->assertOk();
        $empty->assertSee('No activity matches that search.');
    }

    public function test_history_rejects_an_unknown_kind_and_a_long_search(): void
    {
        $user = $this->openBook();

        $kind = $this->actingAs($user)->from(route('desk.activity'))->get(route('desk.activity', ['kind' => 'wire']));
        $kind->assertRedirect(route('desk.activity'));
        $kind->assertSessionHasErrors(['kind' => 'Choose conversions, transfers, corrections, payments, settlements, yield, or cards.']);

        $search = $this->actingAs($user)->from(route('desk.activity'))->get(route('desk.activity', ['q' => str_repeat('a', 81)]));
        $search->assertRedirect(route('desk.activity'));
        $search->assertSessionHasErrors(['q' => 'Keep the search under 80 characters.']);
    }

    public function test_a_statement_splits_each_month_from_later_moves(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-15 12:00:00'));

        try {
            $user = $this->openBook();
            $this->move($user, '100', 'reserve');
            Carbon::setTestNow(Carbon::parse('2026-10-20 12:00:00'));
            $this->move($user, '50', 'payroll');
        } finally {
            Carbon::setTestNow();
        }

        $september = $this->actingAs($user)->get(route('desk.statements', '2026-09'));
        $september->assertOk();
        $september->assertSee('September 2026');
        $september->assertSee('15,000.00');
        $september->assertSee('14,900.00');
        $september->assertSee('8,100.00');
        $september->assertSee('100.00 USD from Operating to Reserve');
        $september->assertDontSee('50.00 USD from Operating to Payroll');

        $october = $this->actingAs($user)->get(route('desk.statements', '2026-10'));
        $october->assertOk();
        $october->assertSee('October 2026');
        $october->assertSee('14,900.00');
        $october->assertSee('14,850.00');
        $october->assertSee('2,050.00');
        $october->assertSee('50.00 USD from Operating to Payroll');
        $october->assertDontSee('15,000.00');
    }

    public function test_a_statement_records_a_conversion_against_the_opening_book(): void
    {
        $this->fakeCoinbaseBook();
        $user = $this->openBook();
        $this->actingAs($user)->postJson(route('convert.store'), [
            'amount' => '1000',
            'from' => 'USD',
            'to' => 'EUR',
        ])->assertOk();

        $response = $this->actingAs($user)->get(route('desk.statements'));

        $response->assertOk();
        $response->assertSee('14,000.00');
        $response->assertSee('920.00');
        $response->assertSee('1,000.00 USD to 920.00 EUR');
    }

    public function test_a_waiting_move_stays_off_the_history_until_it_is_approved(): void
    {
        $requester = $this->openBook();
        $colleague = User::factory()->create(['entity' => CorporateEntity::Business]);
        $this->move($requester, '5000', 'reserve');

        $statement = $this->actingAs($requester)->get(route('desk.statements'));
        $statement->assertOk();
        $statement->assertSee('15,000.00');
        $statement->assertDontSee('5,000.00 USD from Operating to Reserve');
        $statement->assertSee('No movements in this period.');

        $history = $this->actingAs($requester)->get(route('desk.activity'));
        $history->assertOk();
        $history->assertSee('No activity yet.');

        $this->actingAs($colleague)->post(route('desk.approvals.approve', $requester->transferApprovals()->first()))
            ->assertRedirect(route('desk'));

        $approved = $this->actingAs($requester)->get(route('desk.statements'));
        $approved->assertOk();
        $approved->assertSee('10,000.00');
        $approved->assertSee('13,000.00');
        $approved->assertSee('5,000.00 USD from Operating to Reserve');
    }

    public function test_history_and_statements_belong_to_the_signed_in_book(): void
    {
        $owner = $this->openBook();
        $other = $this->openBook();
        $this->move($owner, '500', 'payroll');

        $history = $this->actingAs($other)->get(route('desk.activity'));
        $history->assertOk();
        $history->assertDontSee('500.00 USD from Operating to Payroll');

        $statement = $this->actingAs($other)->get(route('desk.statements'));
        $statement->assertOk();
        $statement->assertDontSee('500.00 USD from Operating to Payroll');
        $statement->assertSee('15,000.00');
    }

    public function test_a_guest_is_sent_to_sign_in_for_history_and_statements(): void
    {
        $this->get(route('desk.activity'))->assertRedirect(route('login'));
        $this->get(route('desk.statements'))->assertRedirect(route('login'));
    }

    public function test_a_statement_rejects_a_month_outside_the_book(): void
    {
        $user = $this->openBook();

        $this->actingAs($user)->get(route('desk.statements', '2026-13'))->assertNotFound();
        $this->actingAs($user)->get(route('desk.statements', '1999-01'))->assertNotFound();
        $this->actingAs($user)->get('/desk/statements/not-a-month')->assertNotFound();
    }

    public function test_the_desk_links_to_history_and_the_statement(): void
    {
        $user = $this->openBook();

        $response = $this->actingAs($user)->get(route('desk.activity'));
        $response->assertOk();

        $desk = $this->actingAs($user)->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee(route('desk.activity'), false);
        $desk->assertSee(route('desk.statements'), false);
    }

    public function test_a_date_ranged_statement_can_be_emailed_or_downloaded_as_csv(): void
    {
        Mail::fake();
        $user = $this->openBook();
        $this->move($user, '250', 'reserve');

        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();

        $emailResponse = $this->actingAs($user)->post(route('desk.statements.deliver'), [
            'from_date' => $from,
            'to_date' => $to,
            'email' => 'treasury@emeraldmint.test',
            'action' => 'email',
        ]);

        $emailResponse->assertRedirect(route('desk.statements', [
            'from_date' => $from,
            'to_date' => $to,
        ]));
        $emailResponse->assertSessionHas('statement_status');

        $csvResponse = $this->actingAs($user)->post(route('desk.statements.deliver'), [
            'from_date' => $from,
            'to_date' => $to,
            'action' => 'download',
        ]);

        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
        $this->assertStringContainsString('250.00 USD from Operating to Reserve', (string) $csvResponse->getContent());
    }

    private function openBook(): User
    {
        $user = User::factory()->create([
            'name' => 'Ada Treasury',
            'entity' => CorporateEntity::Business,
        ]);
        app(PreviewLedger::class)->open($user);

        return $user;
    }

    private function move(User $user, string $amount, string $to): void
    {
        $this->actingAs($user)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => $to,
            'amount' => $amount,
        ])->assertRedirect(route('desk'));
    }

    private function fakeCoinbaseBook(): void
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
    }
}
