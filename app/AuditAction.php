<?php

namespace App;

enum AuditAction: string
{
    case ApplicationApproved = 'application.approved';
    case ApplicationDeclined = 'application.declined';
    case IdentityAccepted = 'identity.accepted';
    case IdentityQuestioned = 'identity.questioned';
    case IdentityDeclined = 'identity.declined';
    case IdentityDocumentViewed = 'identity.document_viewed';
    case ScreeningRecorded = 'screening.recorded';
    case ScreeningCleared = 'screening.cleared';
    case ScreeningBlocked = 'screening.blocked';
    case BookFrozen = 'book.frozen';
    case BookUnfrozen = 'book.unfrozen';
    case ManualCredit = 'book.manual_credit';
    case LedgerReversed = 'ledger.reversed';
    case SampleLeft = 'sample.left';
    case DepositSubmitted = 'deposit.submitted';
    case DepositCredited = 'deposit.credited';
    case DepositDeclined = 'deposit.declined';
    case CardApplied = 'card.applied';
    case CardIssued = 'card.issued';
    case CardDeclined = 'card.declined';
    case FeeUpdated = 'fees.updated';
    case PaymentPrepared = 'payment.prepared';
    case PaymentQueued = 'payment.queued';
    case PaymentReceived = 'payment.received';
    case PaymentApproved = 'payment.approved';
    case PurchasePosted = 'purchase.posted';
    case PurchaseQueued = 'purchase.queued';
    case PurchaseApproved = 'purchase.approved';
    case TermsAccepted = 'terms.accepted';

    public function label(): string
    {
        return match ($this) {
            self::ApplicationApproved => 'Application approved',
            self::ApplicationDeclined => 'Application declined',
            self::IdentityAccepted => 'Identity accepted',
            self::IdentityQuestioned => 'Identity questioned',
            self::IdentityDeclined => 'Identity declined',
            self::IdentityDocumentViewed => 'ID document viewed',
            self::ScreeningRecorded => 'Screening',
            self::ScreeningCleared => 'Sanctions clear',
            self::ScreeningBlocked => 'Sanctions block',
            self::BookFrozen => 'Book frozen',
            self::BookUnfrozen => 'Book reopened',
            self::ManualCredit => 'Manual credit',
            self::LedgerReversed => 'Ledger correction',
            self::SampleLeft => 'Account activity',
            self::DepositSubmitted => 'Deposit submitted',
            self::DepositCredited => 'Deposit credited',
            self::DepositDeclined => 'Deposit declined',
            self::CardApplied => 'Card applied',
            self::CardIssued => 'Card issued',
            self::CardDeclined => 'Card declined',
            self::FeeUpdated => 'Fees updated',
            self::PaymentPrepared => 'Payment prepared',
            self::PaymentQueued => 'Payment waiting',
            self::PaymentReceived => 'Payment noted',
            self::PaymentApproved => 'Payment approved',
            self::PurchasePosted => 'Purchase posted',
            self::PurchaseQueued => 'Purchase waiting',
            self::PurchaseApproved => 'Purchase approved',
            self::TermsAccepted => 'Agreements',
        };
    }
}
