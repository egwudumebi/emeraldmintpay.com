@extends('emails.layouts.mint')

@section('title', 'Verify Your Email Address')
@section('badge', 'Email Verification')

@section('content')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#0f172a;">
        Verify your email, {{ $user->name }}
    </h1>
    <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">
        Please confirm that <strong>{{ $user->email }}</strong> is your email address to activate your Emerald Mint account, receive transaction alerts, and authorize transfers.
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin-bottom:24px;">
        <tr>
            <td style="background-color:#17b889;border-radius:999px;">
                <a href="{{ $verificationUrl }}" style="display:inline-block;padding:13px 28px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;">
                    Verify Email Address &rarr;
                </a>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 8px;font-size:12px;line-height:1.5;color:#64748b;">
        This verification link expires in 60 minutes. If you did not create an account, you can safely ignore this message.
    </p>
    <p style="margin:0;font-size:11px;line-height:1.5;color:#94a3b8;word-break:break-all;">
        Button not working? Copy and paste this link: {{ $verificationUrl }}
    </p>
@endsection

