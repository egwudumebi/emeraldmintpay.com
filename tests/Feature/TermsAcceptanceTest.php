<?php

namespace Tests\Feature;

use App\Exceptions\AgreementClosed;
use App\LegalPack;
use App\Models\AuditEvent;
use App\Models\TermsAcceptance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TermsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_book_stays_closed_until_the_current_terms_are_accepted(): void
    {
        $user = $this->openAccount();
        $other = User::factory()->create(['name' => 'Other Book']);

        $this->assertFalse($user->hasAcceptedCurrentTerms());
        $this->assertSame(0, $user->termsAcceptances()->count());

        $this->actingAs($user)->get(route('desk'))->assertRedirect(route('desk.agreements'));
        $this->actingAs($user)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'payroll',
            'amount' => '100',
        ])->assertRedirect(route('desk.agreements'));
        $this->actingAs($user)->postJson(route('convert.store'), [
            'amount' => '10',
            'from' => 'USD',
            'to' => 'EUR',
        ])->assertForbidden()->assertJsonPath('message', LegalPack::gate());

        $operating = $user->holdings()->where('currency', 'USD')->where('bucket', 'operating')->value('amount');
        $this->assertSame(0, bccomp((string) $operating, '0', 8));

        $page = $this->actingAs($user)->get(route('desk.agreements'));
        $page->assertOk();
        $page->assertSee('I agree and continue');
        $page->assertSee(LegalPack::VERSION);
        $page->assertSee(route('legal.terms'), false);
        $page->assertSee(route('legal.privacy'), false);
        $page->assertSee(route('legal.fees'), false);

        $missing = $this->actingAs($user)->from(route('desk.agreements'))->post(route('desk.agreements.store'), []);
        $missing->assertRedirect(route('desk.agreements'));
        $missing->assertSessionHasErrors([
            'terms' => 'Accept the terms.',
            'privacy' => 'Accept the privacy rules.',
            'fees' => 'Accept the fee schedule.',
        ]);
        $this->assertSame(0, $user->termsAcceptances()->count());

        $accepted = $this->actingAs($user)->post(route('desk.agreements.store'), [
            'terms' => '1',
            'privacy' => '1',
            'fees' => '1',
        ]);
        $accepted->assertRedirect(route('desk'));
        $accepted->assertSessionHas('status', 'You accepted the current terms, privacy rules, and fee schedule. These balances are samples and cannot be withdrawn.');
        $this->assertTrue($user->fresh()?->hasAcceptedCurrentTerms());

        $desk = $this->actingAs($user->fresh())->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee('Your book');
        $desk->assertSee(route('desk.agreements'), false);

        $again = $this->actingAs($user)->post(route('desk.agreements.store'), [
            'terms' => '1',
            'privacy' => '1',
            'fees' => '1',
        ]);
        $again->assertRedirect(route('desk'));
        $again->assertSessionHas('status', 'You have already accepted the current terms, privacy rules, and fee schedule.');
        $this->assertSame(1, $user->termsAcceptances()->where('version', LegalPack::VERSION)->count());

        $event = AuditEvent::query()->first();
        $this->assertNotNull($event);
        $this->assertStringContainsString(LegalPack::VERSION, $event->summary);
        $stored = DB::table('audit_events')->value('summary');
        $this->assertIsString($stored);
        $this->assertStringNotContainsString('Accepted the terms', $stored);

        $audit = $this->actingAs($user)->get(route('desk.audit'));
        $audit->assertOk();
        $audit->assertSee('Accepted the terms, privacy rules, and fee schedule for '.LegalPack::VERSION.'.');

        $hidden = $this->actingAs($other)->get(route('desk.audit'));
        $hidden->assertOk();
        $hidden->assertDontSee('Accepted the terms, privacy rules, and fee schedule for '.LegalPack::VERSION.'.');

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_an_older_version_does_not_open_the_book(): void
    {
        $user = $this->openAccount();
        $user->termsAcceptances()->create([
            'version' => '2020-01-01',
            'accepted_at' => now(),
        ]);

        $this->actingAs($user)->get(route('desk'))->assertRedirect(route('desk.agreements'));
        $this->assertFalse($user->hasAcceptedCurrentTerms());
    }

    public function test_an_acceptance_cannot_be_changed_or_removed(): void
    {
        $user = $this->openAccount();
        $acceptance = $user->acceptCurrentTerms();
        $original = $acceptance->version;

        try {
            $acceptance->version = '2020-01-01';
            $acceptance->save();
            $this->fail('An acceptance was changed.');
        } catch (AgreementClosed $exception) {
            $this->assertSame('An acceptance cannot be changed.', $exception->getMessage());
        }

        $this->assertSame($original, $acceptance->fresh()?->version);

        try {
            $acceptance->delete();
            $this->fail('An acceptance was removed.');
        } catch (AgreementClosed $exception) {
            $this->assertSame('An acceptance cannot be removed.', $exception->getMessage());
        }

        $this->assertNotNull(TermsAcceptance::query()->find($acceptance->id));
    }

    public function test_guests_can_read_the_current_documents(): void
    {
        $this->get(route('desk.agreements'))->assertRedirect(route('login'));

        $terms = $this->get(route('legal.terms'));
        $terms->assertOk();
        $terms->assertSee('Terms of Service');
        $terms->assertSee('password as a hash');
        $terms->assertSee(LegalPack::VERSION);
        $terms->assertDontSee('Passwords are not stored');

        $privacy = $this->get(route('legal.privacy'));
        $privacy->assertOk();
        $privacy->assertSee('password hash');
        $privacy->assertSee('full card number is not stored');
        $privacy->assertDontSee('are not written to a user record');

        $fees = $this->get(route('legal.fees'));
        $fees->assertOk();
        $fees->assertSee('Fee Schedule');
        $fees->assertSee('does not charge a fee');
        $fees->assertSee('Wire or ACH');
        $fees->assertSee('0.00 USD');
    }

    public function test_legal_documents_can_be_downloaded_as_pdf(): void
    {
        foreach (['terms', 'privacy', 'fees'] as $document) {
            $response = $this->get(route('legal.download', $document));
            $response->assertOk();
            $response->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-1.4', (string) $response->getContent());
        }
    }

    /**
     * An account opened before the current agreements: the application accepts
     * them, so the acceptance is cleared to stand for an older version's holder.
     */
    private function openAccount(): User
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'email' => 'ada.terms@emeraldmint.test',
            'password' => 'preview-pass',
            'password_confirmation' => 'preview-pass',
            'entity' => 'personal',
        ]))->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'ada.terms@emeraldmint.test')->first();
        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue($user->hasAcceptedCurrentTerms());
        $user->termsAcceptances()->delete();
        $user->markEmailAsVerified();

        return $user;
    }
}
