<?php

namespace App;

use App\Services\CryptoWalletPool;
use App\Services\PreviewLedger;
use Carbon\CarbonImmutable;

/**
 * The single source for the customer agreements, rendered as web pages and as PDF downloads.
 *
 * @phpstan-type LegalTable array{columns: list<string>, rows: list<list<string>>}
 * @phpstan-type LegalSection array{id: string, heading: string, paragraphs?: list<string>, items?: list<string>, table?: LegalTable, note?: string}
 * @phpstan-type LegalDocument array{key: string, title: string, summary: string, filename: string, sections: list<LegalSection>}
 */
class LegalDocuments
{
    public const KEYS = ['terms', 'privacy', 'fees'];

    public static function effectiveDate(): CarbonImmutable
    {
        return CarbonImmutable::parse(LegalPack::VERSION);
    }

    /**
     * @return LegalDocument|null
     */
    public static function find(string $key): ?array
    {
        $document = match ($key) {
            'terms' => self::terms(),
            'privacy' => self::privacy(),
            'fees' => self::fees(),
            default => null,
        };

        if ($document === null) {
            return null;
        }

        $document['key'] = $key;
        $document['filename'] = 'Emerald-Mint-'.str_replace(' ', '-', $document['title']).'-'.LegalPack::VERSION.'.pdf';

        return $document;
    }

    /**
     * Flatten a section into plain lines for the PDF renderer.
     *
     * @param  LegalSection  $section
     * @return list<string>
     */
    public static function lines(array $section): array
    {
        $lines = $section['paragraphs'] ?? [];

        foreach ($section['items'] ?? [] as $item) {
            $lines[] = '- '.$item;
        }

        foreach ($section['table']['rows'] ?? [] as $row) {
            $lines[] = implode(' | ', array_filter($row, fn (string $cell): bool => $cell !== ''));
        }

        if (isset($section['note'])) {
            $lines[] = $section['note'];
        }

        return $lines;
    }

    /**
     * @return array{title: string, summary: string, sections: list<LegalSection>}
     */
    private static function terms(): array
    {
        $threshold = number_format((float) PreviewLedger::APPROVAL_THRESHOLD, 2);

        return [
            'title' => 'Terms of Service',
            'summary' => 'These terms govern your Emerald Mint Pay account, including how you fund it, move money, and use cards. Please read them carefully and keep a copy for your records.',
            'sections' => [
                [
                    'id' => 'about',
                    'heading' => 'About these terms',
                    'paragraphs' => [
                        'In these terms, "we", "us" and "Emerald Mint" mean Emerald Mint Pay, and "you" means the person or business that opens the account. Your "account" is the Emerald Mint Pay account and every balance held in it.',
                        'Emerald Mint Pay is a financial technology platform, not a bank. Balances held with us are not bank deposits and are not insured by the FDIC or any other government agency.',
                        'These terms, together with our Privacy Policy and Fee Schedule, form the agreement between you and us. If they conflict, these terms apply.',
                    ],
                ],
                [
                    'id' => 'eligibility',
                    'heading' => 'Eligibility and verification',
                    'paragraphs' => [
                        'By opening an Emerald Mint Pay account, you agree to provide accurate identity and corporate entity information, verify your email address, and allow us to store your password as a hash alongside a secure 4-digit Transaction PIN.',
                    ],
                    'items' => [
                        'You must be at least 18 years old and provide your legal name, date of birth, contact details, home address and a valid government-issued identity document.',
                        'If you open a business account, you confirm that you are authorized to act for the business and that its legal name, structure and Employer Identification Number (EIN) are accurate.',
                        'Your account is reviewed by our team before it is approved. Accounts may be subject to compliance review and sanctions screening prior to full settlement privileges.',
                        'You must tell us promptly if any of your details change.',
                    ],
                ],
                [
                    'id' => 'funding',
                    'heading' => 'Funding your account',
                    'paragraphs' => [
                        'Account funding is conducted via supported cryptocurrency rails (USDT, USDC, BTC, ETH) to your assigned Emerald Mint Treasury address. Deposits are verified by our operations team before your balance is credited.',
                        'Transfers sent on unsupported networks or to incorrect addresses cannot be recovered. Always check the network and address shown in your dashboard before sending.',
                    ],
                ],
                [
                    'id' => 'transfers',
                    'heading' => 'Transfers and approvals',
                    'items' => [
                        'Outbound ACH, wire and internal transfers from your balance require your Transaction PIN.',
                        "Transfers of \${$threshold} USD or more require a second approval and may require sanctions clearance before they are executed.",
                        'You are responsible for the accuracy of the beneficiary details you provide. We may decline or hold a transfer that we reasonably believe is unauthorized, unlawful or inaccurate.',
                    ],
                ],
                [
                    'id' => 'cards',
                    'heading' => 'Cards and spending limits',
                    'paragraphs' => [
                        'Cards are issued in the tiers listed in our Fee Schedule, subject to the issuance fee and spending limit for each tier. Card applications funded from your balance must be authorized with your Transaction PIN.',
                        'You may freeze a card at any time from your dashboard. We may freeze or cancel a card if we detect suspicious activity.',
                    ],
                ],
                [
                    'id' => 'security',
                    'heading' => 'Keeping your account secure',
                    'items' => [
                        'Keep your password and Transaction PIN private. We will never ask you for them.',
                        'Tell us immediately through Support if you believe your account, card or credentials have been compromised.',
                        'Review your transactions and statements regularly and report anything you do not recognize.',
                    ],
                ],
                [
                    'id' => 'suspension',
                    'heading' => 'Suspension and closure',
                    'paragraphs' => [
                        'We may freeze your account, hold a transaction or close your account if required by law, if we suspect fraud or misuse, or if you breach these terms. Where we are allowed to, we will tell you why.',
                        'You may ask us to close your account at any time through Support.',
                    ],
                ],
                [
                    'id' => 'changes',
                    'heading' => 'Changes to these terms',
                    'paragraphs' => [
                        'This agreement is version '.LegalPack::VERSION.'. Material updates to these Terms of Service, the Privacy Policy, or the Fee Schedule will require renewed acceptance before continuing account operations.',
                    ],
                ],
                [
                    'id' => 'contact',
                    'heading' => 'Contacting us',
                    'paragraphs' => [
                        'If you have a question or complaint about your account or these terms, contact us through Support in your dashboard. We aim to respond as quickly as we can.',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array{title: string, summary: string, sections: list<LegalSection>}
     */
    private static function privacy(): array
    {
        return [
            'title' => 'Privacy Policy',
            'summary' => 'This policy explains what personal information we collect, why we collect it, how we protect it, and the choices you have.',
            'sections' => [
                [
                    'id' => 'collect',
                    'heading' => 'Information we collect',
                    'paragraphs' => [
                        'We collect the information you give us when you open and use your account:',
                    ],
                    'items' => [
                        'Identity details: your legal name, date of birth, nationality and occupation.',
                        'Contact details: your email address, phone number and home address.',
                        'Identity document details: the type, number, issuing country and expiry date of your document, and the photo or scan you upload.',
                        'Business details, for business accounts: the legal business name, structure, EIN and your role.',
                        'Account activity: balances, deposits, transfers, beneficiaries, card activity and statements.',
                        'Security information: your password hash and Transaction PIN hash, sign-in alerts and records of support requests.',
                    ],
                ],
                [
                    'id' => 'use',
                    'heading' => 'How we use your information',
                    'items' => [
                        'To verify your identity and decide whether to open your account.',
                        'To provide your account: processing deposits, transfers and cards, and producing statements.',
                        'To protect you and us: preventing fraud, screening names against our watch list, and investigating unusual activity.',
                        'To contact you about your account, including verification, security and transaction emails.',
                        'To meet our legal and regulatory obligations.',
                    ],
                ],
                [
                    'id' => 'protect',
                    'heading' => 'How we protect your information',
                    'paragraphs' => [
                        'We store your password hash and Transaction PIN using one-way cryptographic hashing, so they cannot be read back. Account numbers and uploaded identity documents are encrypted at rest. The full card number is not stored; we keep only the last four digits.',
                        'Only staff who review identity checks can open an identity document, and every view is recorded. All deposits, card applications, transfers and administrative actions are recorded in an audit log to protect account integrity and prevent fraud.',
                    ],
                ],
                [
                    'id' => 'share',
                    'heading' => 'When we share information',
                    'paragraphs' => [
                        'We do not sell your personal information. We share it only where needed to run your account, where you ask us to, or where the law requires it.',
                    ],
                    'items' => [
                        'Live chat: when live chat is available, your messages, and for signed-in customers your name and email address, are shared with our chat provider, Tawk.to, so we can answer you.',
                        'Authorities: we may disclose information to regulators, law enforcement or courts when legally required.',
                    ],
                ],
                [
                    'id' => 'retention',
                    'heading' => 'How long we keep information',
                    'paragraphs' => [
                        'We keep your information for as long as your account is open and afterwards for as long as we need it to meet our legal, regulatory, audit and dispute-resolution obligations.',
                    ],
                ],
                [
                    'id' => 'cookies',
                    'heading' => 'Cookies and communications',
                    'paragraphs' => [
                        'Essential session cookies are used strictly for authentication and security. You can review your choices on our Cookie Settings page. We send transactional emails for verification, deposits, card issuance and account updates.',
                    ],
                ],
                [
                    'id' => 'choices',
                    'heading' => 'Your choices',
                    'paragraphs' => [
                        'You can review and update your contact details from your profile. To ask about the information we hold about you, or to request a correction, contact us through Support.',
                    ],
                ],
                [
                    'id' => 'changes',
                    'heading' => 'Changes to this policy',
                    'paragraphs' => [
                        'This policy is version '.LegalPack::VERSION.'. If we make material changes, we will ask you to review and accept the updated policy before continuing to use your account.',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array{title: string, summary: string, sections: list<LegalSection>}
     */
    private static function fees(): array
    {
        return [
            'title' => 'Fee Schedule',
            'summary' => 'This schedule lists every fee that may apply to your Emerald Mint Pay account. We will not charge a fee that is not listed here.',
            'sections' => [
                [
                    'id' => 'account',
                    'heading' => 'Account and transfer fees',
                    'paragraphs' => ['Emerald Mint Pay does not charge a fee for standard Wire or ACH transfers listed below.'],
                    'table' => [
                        'columns' => ['Service', 'Fee'],
                        'rows' => array_map(
                            fn (string $label, string $amount): array => [$label, $amount],
                            array_keys(LegalPack::fees()),
                            array_values(LegalPack::fees()),
                        ),
                    ],
                ],
                [
                    'id' => 'cards',
                    'heading' => 'Card issuance fees',
                    'paragraphs' => ['A one-time issuance fee applies when a card is issued.'],
                    'table' => [
                        'columns' => ['Card tier', 'Details', 'Fee'],
                        'rows' => array_map(
                            fn (CardTier $tier): array => [$tier->value, $tier->specs(), '$'.number_format($tier->feeUsd(), 2).' USD'],
                            CardTier::cases(),
                        ),
                    ],
                ],
                [
                    'id' => 'deposits',
                    'heading' => 'Deposit network fees',
                    'paragraphs' => ['Network fees are set by the network a deposit is sent on and are deducted before your balance is credited.'],
                    'table' => [
                        'columns' => ['Asset', 'Network', 'Fee'],
                        'rows' => array_values(array_map(
                            fn (array $item): array => [(string) $item['name'], (string) $item['network'], $item['fee'].' '.$item['unit']],
                            CryptoWalletPool::fees(),
                        )),
                    ],
                ],
                [
                    'id' => 'changes',
                    'heading' => 'Changes to fees',
                    'paragraphs' => [
                        'This schedule is version '.LegalPack::VERSION.'. We will ask you to accept an updated schedule before any new or higher fee applies to your account.',
                    ],
                ],
            ],
        ];
    }
}
