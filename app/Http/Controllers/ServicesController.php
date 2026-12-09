<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;

class ServicesController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user() instanceof User, 403);

        return view('desk.services', [
            'groups' => [
                'Transfers' => [
                    ['label' => 'Wire Transfer', 'href' => route('desk.payments'), 'icon' => 'wire', 'desc' => 'High-value domestic & international wire'],
                    ['label' => 'Local Transfer', 'href' => route('desk.payments', ['tab' => 'local']), 'icon' => 'transfer', 'desc' => 'ACH same-day clearing network'],
                    ['label' => 'Move dollars', 'href' => route('desk'), 'icon' => 'exchange', 'desc' => 'Instant internal bucket reallocations'],
                ],
                'Crypto & cards' => [
                    ['label' => 'Buy Crypto', 'href' => route('convert'), 'icon' => 'exchange', 'desc' => 'Institutional spot FX & digital assets'],
                    ['label' => 'Preview cards', 'href' => route('desk.cards'), 'icon' => 'card', 'desc' => 'Virtual Visa & Mastercard debit issuance'],
                    ['label' => 'Yield', 'href' => route('desk.yield'), 'icon' => 'yield', 'desc' => 'Daily automated asset yield accruals'],
                ],
                'Deposits' => [
                    ['label' => 'Add Money', 'href' => route('desk.deposit'), 'icon' => 'add', 'desc' => 'Debit card top-ups & direct clearing rail'],
                    ['label' => 'Beneficiaries', 'href' => route('desk.beneficiaries'), 'icon' => 'people', 'desc' => 'Manage verified counterparty routing'],
                ],
                'Statements & alerts' => [
                    ['label' => 'Statement', 'href' => route('desk.statements'), 'icon' => 'statement', 'desc' => 'Export official PDF/CSV accounting books'],
                    ['label' => 'Transactions', 'href' => route('desk.activity'), 'icon' => 'transactions', 'desc' => 'Real-time double-entry settlement logs'],
                    ['label' => 'Alerts', 'href' => route('desk.alerts'), 'icon' => 'bell', 'desc' => 'Security, compliance & transfer notices'],
                ],
                'More' => [
                    ['label' => 'Sanctions', 'href' => route('desk.screening'), 'icon' => 'shield', 'desc' => 'Real-time AML & watch-list screening'],
                    ['label' => 'Agreements', 'href' => route('desk.agreements'), 'icon' => 'check', 'desc' => 'Terms of service & legal master contracts'],
                    ['label' => 'Audit', 'href' => route('desk.audit'), 'icon' => 'lock', 'desc' => 'Encrypted cryptographic activity register'],
                    ['label' => 'Support', 'href' => route('desk.support'), 'icon' => 'support', 'desc' => 'Priority desk concierge & help desk'],
                ],
            ],
        ]);
    }
}
