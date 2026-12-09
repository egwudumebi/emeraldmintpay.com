@extends('emails.layouts.mint')

@section('title', 'Account Application Update')
@section('badge', 'Account Review')

@section('content')
    @php
        $isApproved = $status === \App\ApplicationStatus::Approved;
    @endphp

    <h1 style="margin:0 0 10px;font-size:21px;font-weight:800;color:#0f172a;">
        {{ $isApproved ? 'Your Account Application Was Approved' : 'Account Application Update' }}
    </h1>
    <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">
        Hello {{ $user->name }},
        @if ($isApproved)
            our operations team has approved your account application. You now have full access to deposits, transfers, and corporate cards.
        @else
            our operations team reviewed your account application and could not approve it at this time. Please contact support if you need assistance.
        @endif
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0">
        <tr>
            <td style="background-color:#042429;border-radius:999px;">
                <a href="{{ route('desk') }}" style="display:inline-block;padding:12px 24px;font-size:13px;font-weight:700;color:#ffffff;text-decoration:none;">
                    Open Client Desk &rarr;
                </a>
            </td>
        </tr>
    </table>
@endsection

