@extends('emails.layouts.mint')

@section('title', $heading)
@section('badge', $badge)

@section('content')
    <h1 style="margin:0 0 12px;font-size:21px;font-weight:800;color:#0f172a;">
        {{ $heading }}
    </h1>
    <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">
        Hello {{ $user->name }}, {{ $messageLine }}
    </p>

    @if (count($details) > 0)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:22px;">
            <tr>
                <td style="padding:16px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;">
                        @foreach ($details as $label => $value)
                            <tr>
                                <td style="padding:5px 0;color:#64748b;">{{ $label }}</td>
                                <td align="right" style="padding:5px 0;font-weight:700;color:#0f172a;">{{ $value }}</td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            </tr>
        </table>
    @endif

    @if ($ctaLabel && $ctaUrl)
        <table role="presentation" cellpadding="0" cellspacing="0">
            <tr>
                <td style="background-color:#042429;border-radius:999px;">
                    <a href="{{ $ctaUrl }}" style="display:inline-block;padding:12px 24px;font-size:13px;font-weight:700;color:#ffffff;text-decoration:none;">
                        {{ $ctaLabel }} &rarr;
                    </a>
                </td>
            </tr>
        </table>
    @endif
@endsection

