<?php

namespace App\Services;

use App\ApplicationStatus;
use App\CustodyPartner;
use App\IdentityStatus;
use App\Models\CardPurchase;
use App\Models\LedgerEntry;
use App\Models\PaymentInstruction;
use App\Models\PreviewCard;
use App\Models\SanctionsScreening;
use App\Models\TransferApproval;
use App\Models\User;
use App\Notifications\BookAlert;
use App\ScreeningStatus;

class BookAlerts
{
    public function signedIn(User $user): void
    {
        $user->notify(new BookAlert(
            'Sign-in',
            'You signed in to your account.',
        ));
    }

    public function settled(User $user, LedgerEntry $entry): void
    {
        $user->notify(new BookAlert(
            'Custody settlement',
            'Settled '.$entry->summary().' for '.CustodyPartner::NAME.'. No order was sent to the custodian.',
        ));
    }

    /**
     * @param  list<LedgerEntry>  $entries
     */
    public function yieldPosted(User $user, array $entries): void
    {
        $lines = collect($entries)->map(fn (LedgerEntry $entry): string => $entry->summary())->join(' ');

        $user->notify(new BookAlert(
            'Preview yield',
            'Posted '.$lines.'. This preview accrual is not a live yield product and cannot be withdrawn.',
        ));
    }

    public function converted(User $user, LedgerEntry $entry): void
    {
        $user->notify(new BookAlert(
            'Conversion',
            'Conversion of '.$entry->summary().' is recorded.',
        ));
    }

    public function moved(User $owner, LedgerEntry $entry, ?User $approver = null): void
    {
        $owner->notify(new BookAlert(
            'Dollar move',
            'Moved '.$entry->summary().'.',
        ));

        if ($approver instanceof User && ! $approver->is($owner)) {
            $approver->notify(new BookAlert(
                'Dollar move',
                'You approved '.$entry->summary().' for '.$owner->name.'.',
            ));
        }
    }

    public function approvalRequested(User $requester, TransferApproval $approval): void
    {
        $summary = $approval->summary();

        $requester->notify(new BookAlert(
            'Approval needed',
            'Your move of '.$summary.' is waiting for a second person.',
        ));

        User::query()
            ->where('entity', $requester->entity)
            ->whereKeyNot($requester->id)
            ->orderBy('id')
            ->each(function (User $colleague) use ($requester, $summary): void {
                $colleague->notify(new BookAlert(
                    'Approval needed',
                    $requester->name.' asked to move '.$summary.'. The book is unchanged until you approve it.',
                ));
            });
    }

    public function declined(User $requester, User $colleague, TransferApproval $approval): void
    {
        if ($colleague->is($requester)) {
            return;
        }

        $requester->notify(new BookAlert(
            'Dollar move',
            $colleague->name.' declined '.$approval->summary().'. The book is unchanged.',
        ));
    }

    public function applicationReviewed(User $customer, ApplicationStatus $status): void
    {
        $body = $status === ApplicationStatus::Approved
            ? 'Staff approved your account application.'
            : 'Staff declined your account application.';

        $customer->notify(new BookAlert('Application', $body));
    }

    public function bookFrozen(User $customer, bool $frozen): void
    {
        $customer->notify(new BookAlert(
            'Book',
            $frozen
                ? 'Staff froze this account. Conversions and dollar moves are paused.'
                : 'Staff reopened this account.',
        ));
    }

    public function identitySubmitted(User $customer): void
    {
        $customer->notify(new BookAlert(
            'Identity check',
            'Your identity details are with our team for review. We will let you know if we need anything else.',
        ));

        User::query()
            ->where('staff', true)
            ->whereKeyNot($customer->id)
            ->orderBy('id')
            ->each(function (User $staff) use ($customer): void {
                $staff->notify(new BookAlert(
                    'Identity check',
                    $customer->name.' submitted an identity check.',
                ));
            });
    }

    public function identityDecided(User $customer, IdentityStatus $status, ?string $note = null): void
    {
        $body = match ($status) {
            IdentityStatus::Accepted => 'Staff accepted your identity check. No identity document was checked.',
            IdentityStatus::NeedsInformation => 'Staff need a correction on your identity check. '.$note,
            IdentityStatus::Declined => 'Staff declined your identity check. '.$note,
            default => 'Your identity check was updated.',
        };

        $customer->notify(new BookAlert('Identity check', trim($body)));
    }

    public function leftSample(User $customer): void
    {
        $customer->notify(new BookAlert(
            'Your account is open',
            'Staff approved your application and verified your identity. Transfers, wires, ACH and cards are now available.',
        ));
    }

    public function paymentPrepared(User $owner, PaymentInstruction $payment, ?User $approver = null): void
    {
        $owner->notify(new BookAlert('Partner payment', $payment->receipt()));

        if ($approver instanceof User && ! $approver->is($owner)) {
            $approver->notify(new BookAlert(
                'Partner payment',
                'You approved '.$payment->summary().' for '.$owner->name.'. No bank was contacted.',
            ));
        }
    }

    public function paymentNoted(User $owner, PaymentInstruction $payment): void
    {
        $owner->notify(new BookAlert('Partner payment', $payment->receipt()));
    }

    public function paymentRequested(User $requester, PaymentInstruction $payment): void
    {
        $requester->notify(new BookAlert('Approval needed', $payment->receipt()));

        User::query()
            ->where('entity', $requester->entity)
            ->whereKeyNot($requester->id)
            ->orderBy('id')
            ->each(function (User $colleague) use ($requester, $payment): void {
                $colleague->notify(new BookAlert(
                    'Approval needed',
                    $requester->name.' asked to prepare '.$payment->summary().'. The book is unchanged until you approve it. No bank is contacted.',
                ));
            });
    }

    public function paymentDeclined(User $requester, User $colleague, PaymentInstruction $payment): void
    {
        if ($colleague->is($requester)) {
            return;
        }

        $requester->notify(new BookAlert(
            'Partner payment',
            $colleague->name.' declined '.$payment->summary().'. The book is unchanged.',
        ));
    }

    public function paymentCancelled(User $owner, PaymentInstruction $payment): void
    {
        $owner->notify(new BookAlert(
            'Partner payment',
            'Cancelled '.$payment->summary().'. No bank was contacted.',
        ));
    }

    public function cardIssued(User $holder, PreviewCard $card): void
    {
        $holder->notify(new BookAlert(
            'Corporate card',
            'Issued '.$card->label.' ending '.$card->last4.' on '.$card->accountLabel().' with a ceiling of '.$card->formattedLimit().' USD.',
        ));
    }

    public function cardFrozen(User $holder, PreviewCard $card, bool $frozen): void
    {
        $body = $frozen
            ? 'Froze the card ending '.$card->last4.'. New purchases stop. No card network was contacted.'
            : 'Opened the card ending '.$card->last4.'. Purchases can post again. No card network was contacted.';

        $holder->notify(new BookAlert('Corporate card', $body));
    }

    public function purchasePosted(User $holder, CardPurchase $purchase, ?User $approver = null): void
    {
        $holder->notify(new BookAlert('Card purchase', $purchase->receipt()));

        if ($approver instanceof User && ! $approver->is($holder)) {
            $approver->notify(new BookAlert(
                'Card purchase',
                'You approved '.$purchase->summary().'. No card network was contacted.',
            ));
        }
    }

    public function purchaseRequested(User $holder, CardPurchase $purchase): void
    {
        $holder->notify(new BookAlert('Approval needed', $purchase->receipt()));

        User::query()
            ->where('entity', $holder->entity)
            ->whereKeyNot($holder->id)
            ->orderBy('id')
            ->each(function (User $colleague) use ($holder, $purchase): void {
                $colleague->notify(new BookAlert(
                    'Approval needed',
                    $holder->name.' asked to post '.$purchase->summary().'. The book is unchanged until you approve it. No card network is contacted.',
                ));
            });
    }

    public function purchaseDeclined(User $holder, User $colleague, CardPurchase $purchase): void
    {
        if ($colleague->is($holder)) {
            return;
        }

        $holder->notify(new BookAlert(
            'Card purchase',
            $colleague->name.' declined '.$purchase->summary().'. The book is unchanged.',
        ));
    }

    public function purchaseReturned(User $holder, CardPurchase $purchase): void
    {
        $holder->notify(new BookAlert(
            'Card purchase',
            'Returned '.$purchase->summary().'. The dollars are back on the dollar account. No card network was contacted.',
        ));
    }

    public function screeningRecorded(User $user, SanctionsScreening $screening): void
    {
        $user->notify(new BookAlert('Sanctions screening', $screening->summary()));

        if ($screening->status !== ScreeningStatus::Held) {
            return;
        }

        User::query()
            ->where('staff', true)
            ->whereKeyNot($user->id)
            ->orderBy('id')
            ->each(function (User $staff) use ($user, $screening): void {
                $staff->notify(new BookAlert(
                    'Sanctions screening',
                    $screening->name.' is held on '.$user->name.'\'s account.',
                ));
            });
    }

    public function screeningDecided(User $customer, SanctionsScreening $screening): void
    {
        $customer->notify(new BookAlert('Sanctions screening', $screening->summary()));
    }

    public function corrected(User $customer, LedgerEntry $entry): void
    {
        $customer->notify(new BookAlert(
            'Correction',
            'Staff corrected a ledger line. '.$entry->summary().'.',
        ));
    }
}
