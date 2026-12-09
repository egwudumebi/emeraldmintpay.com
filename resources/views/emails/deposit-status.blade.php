@extends('emails.layouts.mint')

@section('title', 'Deposit Update')
@section('badge', strtoupper($event))

@section('content')
    @php
        $heading = match ($event) {
            'credited' => 'Your Deposit Has Been Credited',
            'declined' => 'Deposit Request Declined',
            default => 'Deposit Notice Received',
        };
        $intro = match ($event) {
            'credited' => 'Your cryptocurrency transfer has been verified on-chain by Emerald Mint Treasury and credited to your account.',
            'declined' => 'We could not verify your cryptocurrency deposit transfer. Please review the note below.',
            default => 'We have received your crypto transfer notice. Treasury operations will verify the transaction on-chain and credit your balance.',
        };
        $badgeBg = match ($event) {
            'credited' => '#d1fae5',
            'declined' => '#ffe4e6',
            default => '#fef3c7',
        };
        $badgeColor = match ($event) {
            'credited' => '#065f46',
            'declined' => '#9f1239',
            default => '#92400e',
        };
    @endphp

    <span style="display:inline-block;background-color:{{ $badgeBg }};color:{{ $badgeColor }};font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;padding:4px 10px;border-radius:999px;margin-bottom:14px;">
        {{ ucfirst($event) }}
    </span>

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
                        <td style="padding:5px 0;color:#64748b;">Amount</td>
                        <td align="right" style="padding:5px 0;font-weight:800;color:#0f172a;font-family:monospace;">{{ $deposit->formattedAmount() }}</td>
                    </tr>
                    @if ($deposit->network)
                        <tr>
                            <td style="padding:5px 0;color:#64748b;">Network</td>
                            <td align="right" style="padding:5px 0;font-weight:700;color:#0f172a;">{{ $deposit->network }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="padding:5px 0;color:#64748b;">Target Account</td>
                        <td align="right" style="padding:5px 0;font-weight:700;color:#0f172a;">{{ $deposit->accountLabel() }}</td>
                    </tr>
                    @if ($deposit->txid)
                        <tr>
                            <td style="padding:5px 0;color:#64748b;">Transaction Hash</td>
                            <td align="right" style="padding:5px 0;font-weight:700;color:#0f172a;font-family:monospace;">{{ substr($deposit->txid, 0, 18) }}...</td>
                        </tr>
                    @endif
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
            <td style="background-color:#042429;border-radius:999px;">
                <a href="{{ route('desk.deposit') }}" style="display:inline-block;padding:12px 24px;font-size:13px;font-weight:700;color:#ffffff;text-decoration:none;">
                    View Deposit Status &rarr;
                </a>
            </td>
        </tr>
    </table>
@endsection

