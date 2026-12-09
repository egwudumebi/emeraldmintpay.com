<?php

namespace App\Http\Controllers;

use App\CardTier;
use App\Http\Requests\CookiePreferenceRequest;
use App\Http\Requests\NewsletterRequest;
use App\LegalPack;
use App\Services\CryptoWalletPool;
use App\Services\OperatingStatus;
use App\Support\LegalDocumentPdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PageController extends Controller
{
    public function banking(OperatingStatus $status): View
    {
        return view('pages.banking', [
            'accounts' => $status->component('accounts'),
            'transfers' => $status->component('transfers'),
        ]);
    }

    public function yields(): View
    {
        return view('pages.yields');
    }

    public function cards(OperatingStatus $status): View
    {
        return view('pages.cards', [
            'cards' => $status->component('cards'),
        ]);
    }

    public function security(): View
    {
        return view('pages.security');
    }

    public function company(): View
    {
        return view('pages.company');
    }

    public function whitepaper(): View
    {
        return view('pages.whitepaper');
    }

    public function developers(): View
    {
        return view('pages.developers');
    }

    public function terms(): View
    {
        return view('pages.terms', [
            'version' => LegalPack::VERSION,
        ]);
    }

    public function privacy(): View
    {
        return view('pages.privacy', [
            'version' => LegalPack::VERSION,
        ]);
    }

    public function fees(): View
    {
        return view('pages.fees', [
            'fees' => LegalPack::fees(),
            'version' => LegalPack::VERSION,
        ]);
    }

    /**
     * Download a legal agreement document as a formatted PDF.
     */
    public function downloadLegal(string $document): Response
    {
        $version = LegalPack::VERSION;

        $payload = match ($document) {
            'terms' => [
                'filename' => "Emerald-Mint-Terms-of-Service-{$version}.pdf",
                'title' => 'Terms of Service',
                'subtitle' => 'Master Service Agreement governing Emerald Mint Pay accounts, digital asset deposits, transfers, and corporate cards.',
                'sections' => [
                    [
                        'heading' => '1. Account Eligibility & Verification',
                        'lines' => [
                            'By opening an Emerald Mint Pay account, you agree to provide accurate identity and corporate entity information, verify your email address, and allow us to store your password as a hash alongside a secure 4-digit Transaction PIN. Accounts may be subject to compliance review and sanctions screening prior to full settlement privileges.',
                        ],
                    ],
                    [
                        'heading' => '2. Digital Asset Deposits & Treasury Custody',
                        'lines' => [
                            'Account funding is conducted via supported cryptocurrency rails (USDT, USDC, BTC, ETH) to your assigned Emerald Mint Treasury address. Transfers sent on unsupported networks or to incorrect addresses cannot be recovered. Deposits are verified on-chain by Treasury operations before crediting your Operating USD or Spot Custody balance.',
                        ],
                    ],
                    [
                        'heading' => '3. Corporate Cards & Spend Limits',
                        'lines' => [
                            'Corporate cards (Visa Infinite Business, World Elite Mastercard, and Visa Commercial Virtual) are issued subject to tier issuance fees and monthly spend limits. Cardholders must authorize balance-funded applications with their Transaction PIN. Cards may be frozen or revoked if suspicious activity is detected.',
                        ],
                    ],
                    [
                        'heading' => '4. Transfers & Dual-Control Approvals',
                        'lines' => [
                            'Outbound ACH, Wire, and internal transfers from your USD balance require your Transaction PIN. Transfers of $5,000.00 USD or more may require secondary entity approval and sanctions clearance before execution.',
                        ],
                    ],
                    [
                        'heading' => '5. Amendments & Versioning',
                        'lines' => [
                            "This agreement is version {$version}. Material updates to these Terms of Service, the Privacy Policy, or the Fee Schedule will require renewed acceptance before continuing account operations.",
                        ],
                    ],
                ],
            ],
            'privacy' => [
                'filename' => "Emerald-Mint-Privacy-Policy-{$version}.pdf",
                'title' => 'Privacy Policy',
                'subtitle' => 'How Emerald Mint Pay collects, encrypts, and protects your account and compliance data.',
                'sections' => [
                    [
                        'heading' => '1. Information We Collect',
                        'lines' => [
                            'We collect your name, email address, corporate entity classification, hashed credentials (password and 4-digit Transaction PIN), and compliance details submitted during identity verification (KYC) and beneficial ownership review.',
                        ],
                    ],
                    [
                        'heading' => '2. Financial & Card Data Protection',
                        'lines' => [
                            'We store your password hash and Transaction PIN using one-way cryptographic hashing. Bank routing references and the full card number are not stored in plaintext (retaining only the last 4 digits where applicable) to minimize exposure.',
                        ],
                    ],
                    [
                        'heading' => '3. Audit Trails & Security Monitoring',
                        'lines' => [
                            'All deposits, card applications, transfers, and administrative actions are recorded in an append-only audit log to protect account integrity, prevent fraud, and satisfy regulatory compliance requirements.',
                        ],
                    ],
                    [
                        'heading' => '4. Communications & Cookies',
                        'lines' => [
                            "We send automated transactional emails for verification, deposits, card issuance, and account updates. Essential session cookies are used strictly for authentication and security. This policy is version {$version}.",
                        ],
                    ],
                ],
            ],
            'fees' => [
                'filename' => "Emerald-Mint-Fee-Schedule-{$version}.pdf",
                'title' => 'Fee Schedule',
                'subtitle' => 'Transparent issuance, clearing, and platform fee schedule for Emerald Mint Pay accounts.',
                'sections' => [
                    [
                        'heading' => '1. Corporate Card Issuance Fees',
                        'lines' => array_map(
                            fn (CardTier $tier): string => sprintf('%s (%s): $%s USD', $tier->value, $tier->specs(), number_format($tier->feeUsd(), 2)),
                            CardTier::cases()
                        ),
                    ],
                    [
                        'heading' => '2. Crypto Deposit Network Fees',
                        'lines' => array_map(
                            fn (array $item): string => sprintf('%s (%s): %s %s', $item['name'], $item['network'], $item['fee'], $item['unit']),
                            CryptoWalletPool::fees()
                        ),
                    ],
                    [
                        'heading' => '3. Platform & Account Transfers',
                        'lines' => array_merge(
                            ['Emerald Mint Pay does not charge a fee for standard Wire or ACH transfers listed below.'],
                            array_map(
                                fn (string $label, string $amount): string => "{$label}: {$amount}",
                                array_keys(LegalPack::fees()),
                                array_values(LegalPack::fees())
                            )
                        ),
                    ],
                ],
            ],
            default => abort(404),
        };

        $pdf = LegalDocumentPdf::render(
            $payload['title'],
            $payload['subtitle'],
            $version,
            $payload['sections']
        );

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$payload['filename'].'"',
            'Content-Length' => (string) strlen($pdf),
        ]);
    }

    public function cookies(Request $request): View
    {
        $preference = $request->session()->get('emerald-mint.cookies', 'essential');

        return view('pages.cookies', [
            'preference' => $preference === 'all' ? 'all' : 'essential',
        ]);
    }

    /**
     * Remember a cookie choice for this preview session.
     */
    public function updateCookies(CookiePreferenceRequest $request): RedirectResponse
    {
        $request->session()->put('emerald-mint.cookies', $request->string('preference')->toString());

        return back()->with('status', 'Cookie preference saved for this preview session.');
    }

    /**
     * Accept a preview signup without storing the address.
     */
    public function updates(NewsletterRequest $request): RedirectResponse
    {
        return back()->with('newsletter', 'You are on the preview list. That address was not stored.');
    }
}
