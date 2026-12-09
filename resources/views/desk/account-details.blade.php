@extends('layouts.app')

@section('title', 'Account Details — Emerald Mint')

@section('content')
<x-desk-page title="Account Details" lede="Share these details to receive money into your account by ACH or wire.">
    @include('partials.desk.flash')

    @if ($detail?->isActive())
        @if ($detail->isSandbox())
            <div class="mb-5 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
                <p class="font-extrabold">Sandbox — not valid for real payments</p>
                <p class="mt-0.5 text-xs">These test details were generated for development. Do not share them or send money to them.</p>
            </div>
        @endif

        @php
            $rows = [
                ['Account holder', $detail->account_holder_name, false],
                ['Bank name', $detail->bank_name, false],
                ['Account number', $detail->account_number, true],
                ['ACH routing number', $detail->ach_routing_number, true],
                ['Wire routing number', $detail->wire_routing_number, true],
                ['SWIFT / BIC (international)', $detail->swift_code, true],
                ['Account type', ucfirst($detail->account_type).' · '.$detail->currency, false],
                ['Bank address', $detail->bank_address, false],
            ];
        @endphp

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
            <section class="rounded-2xl border border-slate-200/90 bg-white shadow-2xs" aria-labelledby="details-heading">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 id="details-heading" class="text-base font-extrabold text-slate-900">Receiving details</h2>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 uppercase ring-1 ring-emerald-200">{{ $detail->status->label() }}</span>
                </div>
                <dl class="divide-y divide-slate-100">
                    @foreach ($rows as [$label, $value, $copyable])
                        @continue(blank($value))
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <dt class="text-xs font-semibold text-slate-500">{{ $label }}</dt>
                            <dd class="flex items-center gap-2 text-right">
                                <span @class(['text-sm font-bold text-slate-900', 'font-mono tracking-wide' => $copyable])>{{ $value }}</span>
                                @if ($copyable)
                                    <button type="button" data-copy="{{ $value }}" class="rounded-lg px-2 py-1 text-[11px] font-bold text-desk-teal ring-1 ring-slate-200 transition hover:bg-emerald-50" aria-label="Copy {{ $label }}">Copy</button>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <aside class="space-y-4">
                <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                    <h3 class="text-sm font-extrabold text-slate-900">Domestic (US) transfers</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600">Give the sender your account number with the <strong>ACH routing number</strong> for direct deposits and ACH payments, or the <strong>wire routing number</strong> for domestic wires.</p>
                </div>
                <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                    <h3 class="text-sm font-extrabold text-slate-900">International wires</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600">Senders outside the US need the <strong>SWIFT / BIC</strong>, your account number, the bank name and address, and your name exactly as shown.</p>
                </div>
                <p class="px-1 text-[11px] leading-relaxed text-slate-400">Issued {{ $detail->issued_at?->format('M j, Y') }}. Emerald Mint Pay is a financial technology platform, not a bank.</p>
            </aside>
        </div>
    @else
        @php
            $steps = [
                ['Account application approved', $applicationStatus === \App\ApplicationStatus::Approved, $applicationStatus?->label() ?? 'Not started'],
                ['Identity verified', $identityStatus === \App\IdentityStatus::Accepted, $identityStatus?->label() ?? 'Not started'],
                ['Account details issued', false, $detail ? 'Requested '.$detail->requested_at?->diffForHumans() : 'Waiting for the steps above'],
            ];
        @endphp

        <section class="max-w-2xl rounded-2xl border border-slate-200/90 bg-white p-6 shadow-2xs" aria-labelledby="pending-heading">
            <h2 id="pending-heading" class="text-lg font-extrabold text-slate-900">
                {{ $detail ? 'Your account details are being issued' : 'Your account details will appear here' }}
            </h2>
            <p class="mt-1.5 text-sm text-slate-600">
                {{ $detail
                    ? 'Our banking partner is opening your account. Your account number, routing numbers and SWIFT code will show here as soon as they are ready.'
                    : 'Once your application is approved and your identity is verified, we request your personal account details automatically.' }}
            </p>

            <ol class="mt-6 space-y-3">
                @foreach ($steps as [$label, $done, $status])
                    <li class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3">
                        <span @class([
                            'inline-flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-black',
                            'bg-desk-teal text-white' => $done,
                            'bg-slate-200 text-slate-500' => ! $done,
                        ])>{{ $done ? '✓' : $loop->iteration }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-slate-900">{{ $label }}</p>
                            <p class="text-xs text-slate-500">{{ $status }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            @if ($identityStatus !== \App\IdentityStatus::Accepted && $identityStatus !== \App\IdentityStatus::Submitted)
                <a href="{{ route('desk.identity') }}" class="mt-6 inline-flex h-11 items-center rounded-xl bg-desk-teal px-5 text-sm font-bold text-white transition hover:brightness-110">Complete verification</a>
            @endif
        </section>
    @endif
</x-desk-page>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-copy]').forEach((button) => {
            button.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(button.dataset.copy);
                    button.textContent = 'Copied';
                    window.setTimeout(() => { button.textContent = 'Copy'; }, 1500);
                } catch {
                    button.textContent = 'Copy failed';
                }
            });
        });
    </script>
@endpush
