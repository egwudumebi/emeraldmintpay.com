@extends('emails.layouts.mint')

@section('title', 'Welcome to Emerald Mint')
@section('badge', 'Account Opened')

@section('content')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#0f172a;">
        Welcome, {{ $user->name }}
    </h1>
    <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">
        Your Emerald Mint account is now open. You can fund your balance via cryptocurrency transfer and apply for corporate Visa or Mastercard cards directly from your client desk.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:24px;">
        <tr>
            <td style="padding:16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;">
                    <tr>
                        <td style="padding:4px 0;color:#64748b;">Account Email</td>
                        <td align="right" style="padding:4px 0;font-weight:700;color:#0f172a;">{{ $user->email }}</td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0;color:#64748b;">Account Balance</td>
                        <td align="right" style="padding:4px 0;font-weight:700;color:#0f172a;">$0.00 USD</td>
                    </tr>
                    <tr>
                        <td style="padding:4px 0;color:#64748b;">Next Step</td>
                        <td align="right" style="padding:4px 0;font-weight:700;color:#17b889;">Fund via Add Money</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0">
        <tr>
            <td style="background-color:#17b889;border-radius:999px;">
                <a href="{{ route('desk.deposit') }}" style="display:inline-block;padding:12px 24px;font-size:13px;font-weight:700;color:#ffffff;text-decoration:none;">
                    Fund Your Account &rarr;
                </a>
            </td>
        </tr>
    </table>
@endsection

