<?php

use App\Http\Controllers\AccountDetailController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\BeneficiaryController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\ConversionController;
use App\Http\Controllers\CustodyQuoteController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\DeskController;
use App\Http\Controllers\IdentityController;
use App\Http\Controllers\IdentityDocumentController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScreeningController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\StatementController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TermsAcceptanceController;
use App\Http\Controllers\TransferApprovalController;
use App\Http\Controllers\YieldController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/rates/currencies', [LandingController::class, 'rates'])->middleware('throttle:60,1')->name('rates.currencies');

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');

Route::get('/register', [RegisterController::class, 'create'])->name('register');
Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1')->name('register.store');

Route::get('/convert', [ConversionController::class, 'index'])->name('convert');
Route::get('/convert/rates', [ConversionController::class, 'rates'])->name('convert.rates');
Route::post('/convert', [DeskController::class, 'convert'])->middleware(['auth', 'verified', 'terms'])->name('convert.store');

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['repair-query', 'signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::get('/desk/agreements', [TermsAcceptanceController::class, 'index'])->name('desk.agreements');
    Route::post('/desk/agreements', [TermsAcceptanceController::class, 'store'])->name('desk.agreements.store');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'verified', 'terms'])->group(function () {
    Route::get('/desk', [DeskController::class, 'index'])->name('desk');
    Route::get('/desk/identity', [IdentityController::class, 'show'])->name('desk.identity');
    Route::get('/desk/account-details', [AccountDetailController::class, 'show'])->name('desk.account-details');
    Route::post('/desk/identity', [IdentityController::class, 'update'])->name('desk.identity.update');
    Route::post('/desk/live-book', [DeskController::class, 'leaveSample'])->name('desk.live');
    Route::get('/desk/activity', [ActivityController::class, 'index'])->name('desk.activity');
    Route::get('/desk/alerts', [AlertController::class, 'index'])->name('desk.alerts');
    Route::post('/desk/alerts', [AlertController::class, 'read'])->name('desk.alerts.read');
    Route::post('/desk/alerts/{notification}', [AlertController::class, 'update'])->name('desk.alerts.update');
    Route::post('/desk/statements/deliver', [StatementController::class, 'deliver'])->name('desk.statements.deliver');
    Route::get('/desk/statements/{month?}', [StatementController::class, 'show'])->where('month', '\d{4}-\d{2}')->name('desk.statements');
    Route::get('/desk/yield', [YieldController::class, 'index'])->name('desk.yield');
    Route::post('/desk/yield', [YieldController::class, 'store'])->name('desk.yield.store');
    Route::post('/desk/custody/quotes', [CustodyQuoteController::class, 'store'])->name('desk.custody.quotes.store');
    Route::post('/desk/custody/quotes/{quote}/settle', [CustodyQuoteController::class, 'settle'])->name('desk.custody.settle');
    Route::get('/desk/cards', [CardController::class, 'index'])->name('desk.cards');
    Route::post('/desk/cards', [CardController::class, 'store'])->name('desk.cards.store');
    Route::post('/desk/cards/apply', [CardController::class, 'apply'])->name('desk.cards.apply');
    Route::post('/desk/cards/{card}/purchases', [CardController::class, 'purchase'])->name('desk.cards.purchases.store');
    Route::post('/desk/cards/{card}/freeze', [CardController::class, 'freeze'])->name('desk.cards.freeze');
    Route::post('/desk/cards/{card}/unfreeze', [CardController::class, 'unfreeze'])->name('desk.cards.unfreeze');
    Route::post('/desk/purchases/{purchase}/approve', [CardController::class, 'approve'])->name('desk.purchases.approve');
    Route::post('/desk/purchases/{purchase}/decline', [CardController::class, 'decline'])->name('desk.purchases.decline');
    Route::post('/desk/purchases/{purchase}/cancel', [CardController::class, 'cancel'])->name('desk.purchases.cancel');
    Route::get('/desk/audit', [AuditController::class, 'index'])->name('desk.audit');
    Route::get('/desk/screening', [ScreeningController::class, 'index'])->name('desk.screening');
    Route::post('/desk/screening', [ScreeningController::class, 'store'])->name('desk.screening.store');
    Route::get('/desk/payments', [PaymentController::class, 'index'])->name('desk.payments');
    Route::post('/desk/payments', [PaymentController::class, 'store'])->name('desk.payments.store');
    Route::post('/desk/payments/{payment}/approve', [PaymentController::class, 'approve'])->name('desk.payments.approve');
    Route::post('/desk/payments/{payment}/decline', [PaymentController::class, 'decline'])->name('desk.payments.decline');
    Route::post('/desk/payments/{payment}/cancel', [PaymentController::class, 'cancel'])->name('desk.payments.cancel');
    Route::post('/desk/transfers', [DeskController::class, 'transfer'])->name('desk.transfer');
    Route::post('/desk/approvals/{transferApproval}/approve', [TransferApprovalController::class, 'approve'])->name('desk.approvals.approve');
    Route::post('/desk/approvals/{transferApproval}/decline', [TransferApprovalController::class, 'decline'])->name('desk.approvals.decline');
    Route::get('/desk/deposit', [DepositController::class, 'index'])->name('desk.deposit');
    Route::post('/desk/deposit', [DepositController::class, 'store'])->name('desk.deposit.store');
    Route::post('/desk/deposit/crypto', [DepositController::class, 'storeCrypto'])->name('desk.deposit.crypto');
    Route::get('/desk/beneficiaries', [BeneficiaryController::class, 'index'])->name('desk.beneficiaries');
    Route::post('/desk/beneficiaries', [BeneficiaryController::class, 'store'])->name('desk.beneficiaries.store');
    Route::delete('/desk/beneficiaries/{beneficiary}', [BeneficiaryController::class, 'destroy'])->name('desk.beneficiaries.destroy');
    Route::get('/desk/security', [SecurityController::class, 'index'])->name('desk.security');
    Route::post('/desk/security', [SecurityController::class, 'update'])->name('desk.security.update');
    Route::get('/desk/services', [ServicesController::class, 'index'])->name('desk.services');
    Route::get('/desk/support', [SupportController::class, 'index'])->name('desk.support');
    Route::post('/desk/support', [SupportController::class, 'store'])->name('desk.support.store');
    Route::post('/desk/support/{ticket}', [SupportController::class, 'update'])->name('desk.support.update');
    Route::post('/desk/support/{ticket}/reply', [SupportController::class, 'reply'])->name('desk.support.reply');
    Route::get('/desk/profile', [ProfileController::class, 'index'])->name('desk.profile');
    Route::post('/desk/profile', [ProfileController::class, 'update'])->name('desk.profile.update');
    Route::post('/desk/profile/password', [ProfileController::class, 'password'])->name('desk.profile.password');
});

Route::middleware(['auth', 'terms', 'staff'])->group(function () {
    Route::get('/operations', [OperationsController::class, 'index'])->name('operations');
    Route::get('/operations/users', [OperationsController::class, 'users'])->name('operations.users');
    Route::get('/operations/identity/{identityCheck}/document', [IdentityDocumentController::class, 'show'])->name('operations.identity.document');
    Route::get('/operations/identity/{identityCheck}/selfie', [IdentityDocumentController::class, 'selfie'])->name('operations.identity.selfie');
    Route::get('/operations/transactions', [OperationsController::class, 'transactions'])->name('operations.transactions');
    Route::get('/operations/cards', [OperationsController::class, 'cards'])->name('operations.cards');
    Route::get('/operations/cryptos', [OperationsController::class, 'cryptos'])->name('operations.cryptos');
    Route::get('/operations/credit', [OperationsController::class, 'creditDesk'])->name('operations.credit');
    Route::get('/operations/fees', [OperationsController::class, 'fees'])->name('operations.fees');
    Route::get('/operations/audit', [OperationsController::class, 'audit'])->name('operations.audit');
    Route::post('/operations/applications/{application}/approve', [OperationsController::class, 'approve'])->name('operations.applications.approve');
    Route::post('/operations/applications/{application}/decline', [OperationsController::class, 'decline'])->name('operations.applications.decline');
    Route::post('/operations/identity-checks/{identityCheck}/accept', [OperationsController::class, 'acceptIdentity'])->name('operations.identity.accept');
    Route::post('/operations/identity-checks/{identityCheck}/question', [OperationsController::class, 'questionIdentity'])->name('operations.identity.question');
    Route::post('/operations/identity-checks/{identityCheck}/decline', [OperationsController::class, 'declineIdentity'])->name('operations.identity.decline');
    Route::post('/operations/accounts/{account}/freeze', [OperationsController::class, 'freeze'])->name('operations.accounts.freeze');
    Route::post('/operations/accounts/{account}/unfreeze', [OperationsController::class, 'unfreeze'])->name('operations.accounts.unfreeze');
    Route::post('/operations/accounts/{account}/credit', [OperationsController::class, 'credit'])->name('operations.accounts.credit');
    Route::post('/operations/entries/{entry}/reverse', [OperationsController::class, 'reverse'])->name('operations.entries.reverse');
    Route::post('/operations/deposits/{deposit}/approve', [OperationsController::class, 'approveDeposit'])->name('operations.deposits.approve');
    Route::post('/operations/deposits/{deposit}/decline', [OperationsController::class, 'declineDeposit'])->name('operations.deposits.decline');
    Route::post('/operations/card-applications/{application}/approve', [OperationsController::class, 'approveCardApplication'])->name('operations.cards.approve');
    Route::post('/operations/card-applications/{application}/decline', [OperationsController::class, 'declineCardApplication'])->name('operations.cards.decline');
    Route::post('/operations/fees/crypto', [OperationsController::class, 'updateCryptoFees'])->name('operations.fees.crypto');
    Route::post('/operations/screenings/{screening}/clear', [OperationsController::class, 'clearScreening'])->name('operations.screenings.clear');
    Route::post('/operations/screenings/{screening}/block', [OperationsController::class, 'blockScreening'])->name('operations.screenings.block');
});

Route::get('/banking', [PageController::class, 'banking'])->name('banking');
Route::get('/yields', [PageController::class, 'yields'])->name('yields');
Route::get('/cards', [PageController::class, 'cards'])->name('cards');
Route::get('/security', [PageController::class, 'security'])->name('security');
Route::get('/company', [PageController::class, 'company'])->name('company');
Route::get('/whitepaper', [PageController::class, 'whitepaper'])->name('whitepaper');
Route::get('/developers', [PageController::class, 'developers'])->name('developers');
Route::get('/status', [StatusController::class, 'index'])->name('status');
Route::get('/status/feed', [StatusController::class, 'feed'])->name('status.feed');

Route::get('/legal/terms', [PageController::class, 'terms'])->name('legal.terms');
Route::get('/legal/privacy', [PageController::class, 'privacy'])->name('legal.privacy');
Route::get('/legal/fees', [PageController::class, 'fees'])->name('legal.fees');
Route::get('/legal/{document}/download', [PageController::class, 'downloadLegal'])
    ->whereIn('document', ['terms', 'privacy', 'fees'])
    ->name('legal.download');
Route::get('/legal/cookies', [PageController::class, 'cookies'])->name('legal.cookies');
Route::post('/legal/cookies', [PageController::class, 'updateCookies'])->name('legal.cookies.update');

Route::post('/updates', [PageController::class, 'updates'])->middleware('throttle:6,1')->name('updates.store');
