@extends('emails.layouts.mint')

@section('title', 'Corporate Card Update')
@section('badge', strtoupper($event))

@section('content')
    @php
        $heading = match ($event) {
            'approved' => 'Your Corporate Card Is Issued',
            'declined' => 'Card Application Declined',
            default => 'Card Application Received',
        };
        $intro = match ($event) {
            'approved' => 'Your issuance fee transfer has been confirmed by Emerald Mint Treasury. Your new card is now active on your desk.',
            'declined' => 'We were unable to approve your card application. Please review the note below.',
            default => 'We received your corporate card application and fee transfer notice. Once confirmed on-chain, your card will be issued.',
        };
    @endphp

    <h1 style="margin:0 0 10px;font-size:21px;font-weight:800;color:#0f172a;">
        {{ $heading }}
    </h1>
    <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">
        Hello {{ $user->name }}, {{ $intro }}
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:20px;">
        <tr>
            <td style="padding:16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;">
                    <tr>
                        <td style="padding:5px 0;color:#64748b;">Card Tier</td>
                        <td align="right" style="padding:5px 0;font-weight:800;color:#0f172a;">{{ $application->card_tier }}</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0;color:#64748b;">Card Label</td>
                        <td align="right" style="padding:5px 0;font-weight:700;color:#0f172a;">{{ $application->label }}</td>
                    </tr>
                    @if ($card)
                        <tr>
                            <td style="padding:5px 0;color:#64748b;">Card Number</td>
                            <td align="right" style="padding:5px 0;font-weight:800;color:#0f172a;font-family:monospace;">&bull;&bull;&bull;&bull; {{ $card->last4 }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="padding:5px 0;color:#64748b;">Monthly Spend Limit</td>
                        <td align="right" style="padding:5px 0;font-weight:700;color:#0f172a;">${{ number_format((float) $application->spend_limit, 2) }} USD</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0;color:#64748b;">Issuance Fee</td>
                        <td align="right" style="padding:5px 0;font-weight:700;color:#0f172a;font-family:monospace;">{{ $application->formattedAmount() }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($note)
        <div style="background-color:#fff1f2;border:1px solid #fecdd3;border-radius:10px;padding:12px 14px;margin-bottom:20px;font-size:13px;color:#9f1239;">
            <strong>Reason:</strong> {{ $note }}
        </div>
    @endif

    <table role="presentation" cellpadding="0" cellspacing="0">
        <tr>
            <td style="background-color:#17b889;border-radius:999px;">
                <a href="{{ route('desk.cards') }}" style="display:inline-block;padding:12px 24px;font-size:13px;font-weight:700;color:#ffffff;text-decoration:none;">
                    Manage My Cards &rarr;
                </a>
            </td>
        </tr>
    </table>
@endsection

