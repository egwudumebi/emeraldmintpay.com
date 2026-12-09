<?php

namespace Tests\Feature;

use App\CorporateEntity;
use App\Exceptions\AuditClosed;
use App\Models\AuditEvent;
use App\Models\User;
use App\ScreeningStatus;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reviewer_can_clear_a_hold_and_an_operator_can_freeze_the_book(): void
    {
        $customer = $this->liveBook();
        $other = User::factory()->create(['name' => 'Other Book']);
        $reviewer = User::factory()->reviewer()->create(['name' => 'Mina Review']);
        $operator = User::factory()->operator()->create(['name' => 'Bea Operate']);

        $this->actingAs($customer)->post(route('desk.screening.store'), [
            'name' => 'Held Sample Trading',
        ])->assertRedirect(route('desk.screening'));

        $screening = $customer->sanctionsScreenings()->first();
        $this->assertNotNull($screening);

        $this->actingAs($operator)->post(route('operations.screenings.clear', $screening))->assertForbidden();
        $this->assertSame(ScreeningStatus::Held, $screening->fresh()?->status);

        $operatorDesk = $this->actingAs($operator)->get(route('operations'));
        $operatorDesk->assertOk();
        $operatorDesk->assertDontSee(route('operations.screenings.clear', $screening), false);
        $operatorDesk->assertSee(route('operations.accounts.freeze', $customer), false);

        $reviewerDesk = $this->actingAs($reviewer)->get(route('operations'));
        $reviewerDesk->assertOk();
        $reviewerDesk->assertSee(route('operations.screenings.clear', $screening), false);
        $reviewerDesk->assertDontSee(route('operations.accounts.freeze', $customer), false);

        $this->actingAs($reviewer)->post(route('operations.accounts.freeze', $customer))->assertForbidden();
        $this->assertNull($customer->fresh()?->frozen_at);

        $this->actingAs($reviewer)->post(route('operations.screenings.clear', $screening))->assertRedirect(route('operations'));
        $this->assertSame(ScreeningStatus::Clear, $screening->fresh()?->status);

        $this->actingAs($operator)->post(route('operations.accounts.freeze', $customer))->assertRedirect(route('operations'));
        $this->assertNotNull($customer->fresh()?->frozen_at);

        $stored = DB::table('audit_events')->pluck('summary');
        $this->assertNotEmpty($stored);
        foreach ($stored as $summary) {
            $this->assertIsString($summary);
            $this->assertStringNotContainsString('Held Sample Trading', $summary);
        }

        $audit = $this->actingAs($customer->fresh())->get(route('desk.audit'));
        $audit->assertOk();
        $audit->assertSee('Held Sample Trading is held on the preview list.');
        $audit->assertSee('Cleared Held Sample Trading on the preview sanctions list.');
        $audit->assertSee('Froze the preview book for Ada Screen.');
        $audit->assertSee('encrypted');

        $hidden = $this->actingAs($other)->get(route('desk.audit'));
        $hidden->assertOk();
        $hidden->assertDontSee('Held Sample Trading');
        $hidden->assertDontSee('Ada Screen');
    }

    public function test_a_prepared_wire_is_audited_without_the_account_number(): void
    {
        $user = $this->liveBook();

        $this->actingAs($user)->post(route('desk.payments.store'), [
            'rail' => 'wire',
            'direction' => 'send',
            'bucket' => 'operating',
            'amount' => '100.00',
            'counterparty_name' => 'Bea Vendor',
            'bank_name' => 'Example Bank',
            'routing_number' => '999999999',
            'account_number' => '123456789012',
            'reference' => 'Invoice 14',
        ])->assertRedirect(route('desk.payments'));

        $event = AuditEvent::query()->first();
        $this->assertNotNull($event);
        $this->assertStringContainsString('Bea Vendor', $event->summary);
        $this->assertStringNotContainsString('123456789012', $event->summary);

        $stored = DB::table('audit_events')->value('summary');
        $this->assertIsString($stored);
        $this->assertStringNotContainsString('Bea Vendor', $stored);
        $this->assertStringNotContainsString('123456789012', $stored);
    }

    public function test_an_audit_line_cannot_be_changed_or_removed(): void
    {
        $user = $this->liveBook();
        $this->actingAs($user)->post(route('desk.screening.store'), [
            'name' => 'North Market',
        ])->assertRedirect(route('desk.screening'));

        $event = AuditEvent::query()->first();
        $this->assertNotNull($event);
        $original = $event->summary;

        try {
            $event->summary = 'changed';
            $event->save();
            $this->fail('An audit line was changed.');
        } catch (AuditClosed $exception) {
            $this->assertSame('An audit line cannot be changed.', $exception->getMessage());
        }

        $this->assertSame($original, $event->fresh()?->summary);

        try {
            $event->delete();
            $this->fail('An audit line was removed.');
        } catch (AuditClosed $exception) {
            $this->assertSame('An audit line cannot be removed.', $exception->getMessage());
        }

        $this->assertNotNull(AuditEvent::query()->find($event->id));
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $this->get(route('desk.audit'))->assertRedirect(route('login'));

        $page = $this->get(route('security'));
        $page->assertOk();
        $page->assertSee('Bank-Grade Encryption');
        $page->assertSee('Audit lines are encrypted with the application key.');
    }

    public function test_admin_login_redirects_directly_to_operations(): void
    {
        $admin = User::factory()->staff()->create([
            'email' => 'admin.login@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => CorporateEntity::Institutional,
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'admin.login@emeraldmint.test',
            'password' => 'preview-pass',
            'entity' => 'institutional',
        ]);

        $response->assertRedirect(route('operations'));
        $this->assertAuthenticatedAs($admin);
    }

    private function liveBook(): User
    {
        $this->post(route('register.store'), $this->registrationDetails([
            'email' => 'ada.screen@emeraldmint.test',
            'password' => 'preview-pass',
            'password_confirmation' => 'preview-pass',
            'entity' => 'personal',
        ]))->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'ada.screen@emeraldmint.test')->first();
        $this->assertInstanceOf(User::class, $user);
        $user->markEmailAsVerified();
        $user->holdings()->delete();
        app(PreviewLedger::class)->open($user);
        $user->forceFill([
            'name' => 'Ada Screen',
            'live_cleared_at' => now(),
        ])->save();
        $user->acceptCurrentTerms();

        return $user->fresh() ?? $user;
    }
}
