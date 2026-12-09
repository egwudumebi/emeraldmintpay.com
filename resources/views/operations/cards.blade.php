@extends('layouts.app')

@section('title', 'Card Applications & Issued Cards — Platform Operations')

@section('content')
<x-desk-page title="Card Operations" lede="Verify card issuance fee payments and manage issued corporate cards across all accounts.">
    @include('partials.desk.flash')

    {{-- Top KPI Strip --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Pending Fee Verification</p>
            <p class="mt-2 font-mono text-2xl font-black text-amber-600">{{ number_format($pendingCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">Applications awaiting confirmation</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Approved Applications</p>
            <p class="mt-2 font-mono text-2xl font-black text-emerald-600">{{ number_format($approvedCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">Confirmed &amp; minted</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Active Issued Cards</p>
            <p class="mt-2 font-mono text-2xl font-black text-slate-900">{{ number_format($totalIssuedCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">Live across all client accounts</p>
        </div>
    </div>

    {{-- Card Applications Queue --}}
    <section class="mb-6 rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-black text-slate-900">Card Applications &amp; Fee Payments</h2>
                <p class="text-xs text-slate-500">All client card requests funded via crypto transfer</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 font-mono text-xs font-bold text-slate-600">
                {{ $cardApplications->count() }} Total
            </span>
        </div>

        @if ($cardApplications->isEmpty())
            <div class="py-12 text-center text-sm text-slate-400">
                No card applications submitted yet.
            </div>
        @else
            <ul class="mt-5 space-y-4">
                @foreach ($cardApplications as $app)
                    <li class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 transition hover:border-slate-300 hover:bg-white">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-sm font-black text-slate-900">#CARD-APP-{{ str_pad((string) $app->id, 4, '0', STR_PAD_LEFT) }}</span>
                                    <span class="rounded-md bg-desk-navy px-2 py-0.5 text-[10px] font-bold text-emerald-300">{{ $app->card_tier }}</span>
                                    <span class="rounded-md bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700 uppercase">{{ $app->network }}</span>
                                    <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">${{ number_format((float) $app->spend_limit, 2) }} Limit</span>
                                </div>
                                <p class="mt-1.5 text-xs text-slate-600">
                                    Label: <strong class="text-slate-900">{{ $app->label }}</strong> · Applicant: <strong class="text-slate-900">{{ $app->holder?->name }}</strong> ({{ $app->holder?->email }})
                                </p>
                                <time class="mt-1 block text-[11px] text-slate-400">Submitted {{ $app->created_at?->format('M j, Y g:i A') }}</time>
                            </div>

                            <span @class([
                                'rounded-full px-3 py-1 text-[10px] font-bold uppercase',
                                'bg-amber-100 text-amber-800' => $app->status === \App\CardApplicationStatus::Pending,
                                'bg-emerald-100 text-emerald-800' => $app->status === \App\CardApplicationStatus::Approved,
                                'bg-rose-100 text-rose-800' => $app->status === \App\CardApplicationStatus::Declined,
                            ])>
                                {{ $app->status->label() }}
                            </span>
                        </div>

                        <div class="mt-3 grid gap-2 rounded-xl bg-white p-3 text-xs ring-1 ring-slate-200/80 sm:grid-cols-3">
                            <div>
                                <span class="text-slate-400">Fee Paid</span>
                                <p class="font-mono font-bold text-slate-900">{{ $app->formattedAmount() }} ({{ $app->crypto_network }})</p>
                            </div>
                            <div>
                                <span class="text-slate-400">Treasury Address</span>
                                <p class="font-mono font-bold text-slate-800 truncate">{{ $app->assigned_address }}</p>
                            </div>
                            <div>
                                <span class="text-slate-400">TXID</span>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-slate-900 truncate">{{ $app->txid }}</span>
                                    @if ($app->explorerUrl())
                                        <a href="{{ $app->explorerUrl() }}" target="_blank" class="shrink-0 font-bold text-desk-teal hover:underline">Explorer ↗</a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if ($app->status === \App\CardApplicationStatus::Pending && $canOperate)
                            <div class="mt-4 flex flex-wrap items-center gap-2.5 border-t border-slate-100 pt-3">
                                <form method="POST" action="{{ route('operations.cards.approve', $app) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl bg-desk-teal px-4 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600">
                                        ✓ Confirm Fee &amp; Issue Card
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('operations.cards.decline', $app) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    <input name="note" placeholder="Decline reason..." class="h-9 w-52 rounded-xl border border-slate-200 bg-white px-3 text-xs text-slate-900 outline-none focus:border-red-400">
                                    <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl border border-red-200 bg-red-50 px-3 text-xs font-bold text-red-700 transition hover:bg-red-100">
                                        Decline
                                    </button>
                                </form>
                            </div>
                        @elseif ($app->card)
                            <p class="mt-2.5 text-xs font-semibold text-emerald-700">
                                ✓ Issued Card: •••• {{ $app->card->last4 }} · Reviewed {{ $app->reviewed_at?->diffForHumans() }}
                            </p>
                        @elseif ($app->admin_note)
                            <p class="mt-2.5 text-xs font-semibold text-rose-700">
                                ✕ Note: {{ $app->admin_note }}
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Issued Cards Directory --}}
    <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-black text-slate-900">Issued Cards Directory</h2>
                <p class="text-xs text-slate-500">All active and frozen cards across platform accounts</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 font-mono text-xs font-bold text-slate-600">{{ $issuedCards->count() }} Cards</span>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-[10px] tracking-wider text-slate-400 uppercase">
                        <th class="pb-3 font-extrabold">Cardholder / Label</th>
                        <th class="pb-3 font-extrabold">Account Owner</th>
                        <th class="pb-3 font-extrabold">Tier &amp; Network</th>
                        <th class="pb-3 font-extrabold">Number</th>
                        <th class="pb-3 font-extrabold">Spend Limit</th>
                        <th class="pb-3 font-extrabold text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($issuedCards as $card)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 pr-3 font-bold text-slate-900">{{ $card->label }}</td>
                            <td class="py-3 px-3">
                                <p class="font-semibold text-slate-800">{{ $card->holder?->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $card->holder?->email }}</p>
                            </td>
                            <td class="py-3 px-3">
                                <span class="font-semibold text-slate-700">{{ $card->card_tier ?? 'Commercial' }}</span>
                                <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] uppercase text-slate-600">{{ $card->network ?? 'visa' }}</span>
                            </td>
                            <td class="py-3 px-3 font-mono font-bold text-slate-700">{{ $card->mask() }}</td>
                            <td class="py-3 px-3 font-mono font-bold text-slate-900">${{ $card->formattedLimit() }}</td>
                            <td class="py-3 pl-3 text-right">
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase',
                                    'bg-emerald-100 text-emerald-800' => $card->status === \App\CardStatus::Open,
                                    'bg-amber-100 text-amber-800' => $card->status !== \App\CardStatus::Open,
                                ])>{{ $card->status->label() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">No cards issued yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-desk-page>
@endsection

