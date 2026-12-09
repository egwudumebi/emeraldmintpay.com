<?php

namespace Tests\Feature;

use App\ApplicationStatus;
use App\CardApplicationStatus;
use App\DepositStatus;
use App\Mail\AccountStatusMail;
use App\Mail\CardApplicationMail;
use App\Mail\DepositStatusMail;
use App\Mail\VerifyEmailMail;
use App\Mail\WelcomeAccountMail;
use App\Models\User;
use App\Services\CryptoWalletPool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AutomatedEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_and_welcome_emails_are_sent_on_registration_and_verification(): void
    {
        Mail::fake();

        $this->post(route('register.store'), $this->registrationDetails([
            'email' => 'newclient@emeraldmint.test',
            'password' => 'preview-pass',
            'password_confirmation' => 'preview-pass',
            'entity' => 'personal',
        ]))->assertRedirect(route('verification.notice'));

        Mail::assertSent(VerifyEmailMail::class, function (VerifyEmailMail $mail): bool {
            $html = $mail->render();

            return $mail->hasTo('newclient@emeraldmint.test')
                && str_contains($html, 'Verify Email Address');
        });

        $user = User::query()->where('email', 'newclient@emeraldmint.test')->firstOrFail();
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );

        $this->actingAs($user)->get($url)->assertRedirect(route('desk'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        Mail::assertSent(WelcomeAccountMail::class, function (WelcomeAccountMail $mail): bool {
            $html = $mail->render();

            return $mail->hasTo('newclient@emeraldmint.test')
                && str_contains($html, 'EMERALD MINT')
                && str_contains($html, '$0.00 USD');
        });
    }

    public function test_deposit_submitted_and_credited_emails_are_sent(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'depositor@emeraldmint.test']);
        $user->acceptCurrentTerms();
        $staff = User::factory()->staff()->create();
        $address = CryptoWalletPool::addressFor($user, 'USDT', 'Tron (TRC-20)');

        $this->actingAs($user)->post(route('desk.deposit.crypto'), [
            'currency' => 'USDT',
            'network' => 'Tron (TRC-20)',
            'assigned_address' => $address,
            'amount' => '500.00',
            'txid' => '0xabc1234567890abcdef',
            'bucket' => 'operating',
        ])->assertRedirect(route('desk.deposit'));

        Mail::assertSent(DepositStatusMail::class, fn (DepositStatusMail $mail): bool => $mail->event === 'submitted' && $mail->hasTo('depositor@emeraldmint.test'));

        $deposit = $user->depositRequests()->firstOrFail();
        $this->assertSame(DepositStatus::Pending, $deposit->status);

        $this->actingAs($staff)->post(route('operations.deposits.approve', $deposit))
            ->assertRedirect(route('operations'));

        Mail::assertSent(DepositStatusMail::class, function (DepositStatusMail $mail): bool {
            $html = $mail->render();

            return $mail->event === 'credited'
                && str_contains($html, 'Your Deposit Has Been Credited')
                && str_contains($html, '500.00 USDT');
        });
    }

    public function test_card_application_submitted_and_approved_emails_are_sent(): void
    {
        Mail::fake();

        $user = User::factory()->create(['email' => 'cardholder@emeraldmint.test']);
        $user->acceptCurrentTerms();
        $staff = User::factory()->staff()->create();
        $address = CryptoWalletPool::addressFor($user, 'USDT', 'Tron (TRC-20)');

        $this->actingAs($user)->post(route('desk.cards.apply'), [
            'card_tier' => 'Visa Infinite Business',
            'label' => 'Executive Card',
            'currency' => 'USDT',
            'crypto_network' => 'Tron (TRC-20)',
            'assigned_address' => $address,
            'amount_paid' => '65.00',
            'txid' => '0xcardtxid1234567890',
        ])->assertRedirect(route('desk.cards'));

        Mail::assertSent(CardApplicationMail::class, fn (CardApplicationMail $mail): bool => $mail->event === 'submitted' && $mail->hasTo('cardholder@emeraldmint.test'));

        $application = $user->cardApplications()->firstOrFail();
        $this->assertSame(CardApplicationStatus::Pending, $application->status);

        $this->actingAs($staff)->post(route('operations.cards.approve', $application))
            ->assertRedirect(route('operations'));

        Mail::assertSent(CardApplicationMail::class, function (CardApplicationMail $mail): bool {
            $html = $mail->render();

            return $mail->event === 'approved'
                && str_contains($html, 'Your Corporate Card Is Issued')
                && str_contains($html, 'Executive Card');
        });
    }

    public function test_account_status_email_renders_cleanly(): void
    {
        $user = User::factory()->create(['email' => 'approved@emeraldmint.test']);
        $mail = new AccountStatusMail($user, ApplicationStatus::Approved);
        $html = $mail->render();

        $this->assertStringContainsString('Your Account Application Was Approved', $html);
        $this->assertStringContainsString('EMERALD MINT', $html);
    }
}
