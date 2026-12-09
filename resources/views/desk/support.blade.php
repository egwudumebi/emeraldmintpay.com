@extends('layouts.app')

@section('title', 'Concierge & Support — Emerald Mint')

@section('content')
<x-desk-page title="Concierge & Support" lede="Direct institutional liaison for wire clearance, account parameters, and technical assistance.">
    @include('partials.desk.flash')

    {{-- Top Concierge Header & Stats --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold tracking-[0.12em] text-slate-400 uppercase">Desk Liaison</p>
                <span class="inline-flex size-2 rounded-full bg-emerald-400 animate-pulse"></span>
            </div>
            <p class="mt-2 font-bold text-slate-900">Institutional Concierge</p>
            <p class="mt-0.5 text-xs text-slate-500">24/7 dedicated routing</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
            <p class="text-xs font-bold tracking-[0.12em] text-slate-400 uppercase">Avg Response Time</p>
            <p class="mt-2 font-bold text-emerald-600">&lt; 15 Minutes</p>
            <p class="mt-0.5 text-xs text-slate-500">High-priority SLA</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
            <p class="text-xs font-bold tracking-[0.12em] text-slate-400 uppercase">Open Cases</p>
            <p class="mt-2 font-mono text-xl font-extrabold text-slate-900">
                {{ $tickets->where('status', \App\TicketStatus::Open)->count() }}
            </p>
            <p class="mt-0.5 text-xs text-slate-500">Active inquiries</p>
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs">
            <p class="text-xs font-bold tracking-[0.12em] text-slate-400 uppercase">Total Tickets</p>
            <p class="mt-2 font-mono text-xl font-extrabold text-slate-900">{{ $tickets->count() }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Recorded on book</p>
        </div>
    </div>

    {{-- Main Two-Column Concierge Interface --}}
    <div class="grid gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
        {{-- Left Column: Ticket Creation & Directory --}}
        <div class="space-y-6">
            {{-- Ticket Creation Card --}}
            <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
                <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-2xl bg-desk-navy text-emerald-300">
                        @include('partials.desk.icon', ['name' => 'support', 'class' => 'size-5'])
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Open a ticket</h2>
                        <p class="text-xs text-slate-500">Submit an inquiry to operations</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('desk.support.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <label class="block text-xs font-semibold text-slate-600">
                        Subject
                        <input
                            name="subject"
                            value="{{ old('subject') }}"
                            placeholder="Brief description of the request"
                            class="mt-1.5 h-11 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm font-semibold text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('subject') ? 'border-red-400' : '' }}"
                        >
                    </label>

                    <label class="block text-xs font-semibold text-slate-600">
                        Message
                        <textarea
                            name="message"
                            rows="4"
                            placeholder="Describe your inquiry or instruction in detail..."
                            class="mt-1.5 w-full rounded-xl border border-slate-200/90 bg-slate-50/70 p-3.5 text-sm text-slate-900 outline-none transition hover:border-slate-300 focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 {{ $errors->has('message') ? 'border-red-400' : '' }}"
                        >{{ old('message') }}</textarea>
                    </label>

                    @if ($errors->any())
                        <p class="text-xs font-semibold text-red-600">{{ $errors->first() }}</p>
                    @endif

                    <button
                        type="submit"
                        class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-full bg-desk-navy px-5 text-xs font-bold text-white shadow-xs transition hover:bg-desk-teal sm:text-sm"
                    >
                        <span>Submit ticket</span>
                        <span class="text-emerald-300">→</span>
                    </button>
                </form>
            </section>

            {{-- Tickets List Directory --}}
            <section class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs sm:p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-extrabold tracking-wide text-slate-900 uppercase">Your tickets</h2>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">{{ $tickets->count() }}</span>
                </div>

                @if ($tickets->isEmpty())
                    <div class="py-8 text-center">
                        <span class="mx-auto flex size-10 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                            @include('partials.desk.icon', ['name' => 'support', 'class' => 'size-5'])
                        </span>
                        <p class="mt-2 text-xs font-medium text-slate-500">No tickets yet.</p>
                    </div>
                @else
                    <ul class="mt-3 divide-y divide-slate-100">
                        @foreach ($tickets as $ticket)
                            @php
                                $isSelected = $selected && $selected->id === $ticket->id;
                            @endphp
                            <li>
                                <a
                                    href="{{ route('desk.support', ['ticket' => $ticket->id]) }}"
                                    class="group -mx-2 flex flex-col gap-1 rounded-2xl p-3 transition {{ $isSelected ? 'bg-emerald-50/80 ring-1 ring-emerald-200/80' : 'hover:bg-slate-50' }}"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="truncate text-xs font-extrabold {{ $isSelected ? 'text-desk-teal' : 'text-slate-900' }}">
                                            {{ $ticket->subject }}
                                        </p>
                                        <span @class([
                                            'inline-flex shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold',
                                            'bg-emerald-100 text-emerald-800' => $ticket->status === \App\TicketStatus::Open,
                                            'bg-slate-200 text-slate-700' => $ticket->status === \App\TicketStatus::Closed,
                                        ])>
                                            {{ $ticket->status->label() }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between text-[11px] text-slate-400">
                                        <span>Case #{{ str_pad((string) $ticket->id, 5, '0', STR_PAD_LEFT) }}</span>
                                        <time datetime="{{ $ticket->created_at?->toAtomString() }}">{{ $ticket->created_at?->format('M j, Y') }}</time>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Right Column: Interactive Conversation Window --}}
        <section class="flex flex-col justify-between rounded-3xl border border-slate-200/90 bg-white shadow-xs">
            @if ($selected)
                {{-- Header Bar --}}
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-5 sm:p-6">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-bold text-slate-400">CASE #{{ str_pad((string) $selected->id, 5, '0', STR_PAD_LEFT) }}</span>
                            <span @class([
                                'inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold',
                                'bg-emerald-100 text-emerald-800' => $selected->status === \App\TicketStatus::Open,
                                'bg-red-100 text-red-700' => $selected->status === \App\TicketStatus::Closed,
                            ])>
                                {{ $selected->status->label() }}
                            </span>
                        </div>
                        <h2 class="mt-1 text-lg font-black tracking-tight text-slate-900 sm:text-xl">
                            {{ $selected->subject }}
                        </h2>
                        <p class="text-xs text-slate-400">
                            Opened by you on {{ $selected->created_at?->format('M j, Y g:i A') }}
                        </p>
                    </div>

                    @if ($selected->status === \App\TicketStatus::Open)
                        <form method="POST" action="{{ route('desk.support.update', $selected) }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 text-xs font-bold text-slate-700 transition hover:border-red-300 hover:bg-red-50 hover:text-red-700"
                            >
                                @include('partials.desk.icon', ['name' => 'close', 'class' => 'size-3 text-slate-400'])
                                <span>Close ticket</span>
                            </button>
                        </form>
                    @endif
                </div>

                {{-- Messages Thread View --}}
                <div class="flex-1 space-y-4 overflow-y-auto p-5 sm:p-6 bg-slate-50/40 max-h-[32rem]">
                    {{-- Initial Message --}}
                    <div class="flex items-start gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-desk-navy text-xs font-bold text-white shadow-2xs">
                            {{ \Illuminate\Support\Str::substr(auth()->user()?->name ?? 'You', 0, 1) }}
                        </div>
                        <div class="flex-1 rounded-2xl rounded-tl-xs border border-slate-200/80 bg-white p-4 shadow-2xs">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                <span class="text-xs font-extrabold text-slate-900">{{ auth()->user()?->name ?? 'You' }} (Account Holder)</span>
                                <time class="text-[11px] text-slate-400">{{ $selected->created_at?->format('M j, Y g:i A') }}</time>
                            </div>
                            <p class="mt-2.5 whitespace-pre-wrap text-sm leading-relaxed text-slate-700">{{ $selected->message }}</p>
                        </div>
                    </div>

                    {{-- Staff Automated ACK / Response banner --}}
                    <div class="flex items-start gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-xs font-bold text-white shadow-2xs">
                            M
                        </div>
                        <div class="flex-1 rounded-2xl rounded-tl-xs border border-emerald-200 bg-emerald-50/60 p-4 shadow-2xs">
                            <div class="flex items-center justify-between border-b border-emerald-100 pb-2">
                                <span class="text-xs font-extrabold text-emerald-950">Emerald Mint Concierge Desk</span>
                                <span class="rounded-md bg-emerald-200/60 px-1.5 py-0.5 text-[10px] font-bold text-emerald-900 uppercase">Operations Staff</span>
                            </div>
                            <p class="mt-2.5 text-sm leading-relaxed text-emerald-950">
                                Your message has been received by operations desk staff. Inquiries regarding settlements or account limits are prioritized for rapid clearing review.
                            </p>
                        </div>
                    </div>

                    {{-- Subsequent Replies --}}
                    @foreach ($selected->messages as $msg)
                        <div class="flex items-start gap-3">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-desk-navy text-xs font-bold text-white shadow-2xs">
                                {{ \Illuminate\Support\Str::substr($msg->author?->name ?? 'You', 0, 1) }}
                            </div>
                            <div class="flex-1 rounded-2xl rounded-tl-xs border border-slate-200/80 bg-white p-4 shadow-2xs">
                                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                    <span class="text-xs font-extrabold text-slate-900">{{ $msg->author?->name ?? 'You' }}</span>
                                    <time class="text-[11px] text-slate-400">{{ $msg->created_at?->format('M j, Y g:i A') }}</time>
                                </div>
                                <p class="mt-2.5 whitespace-pre-wrap text-sm leading-relaxed text-slate-700">{{ $msg->message }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Reply Composer --}}
                @if ($selected->status === \App\TicketStatus::Open)
                    <form method="POST" action="{{ route('desk.support.reply', $selected) }}" class="border-t border-slate-100 p-4 sm:p-5 bg-white rounded-b-3xl">
                        @csrf
                        <div class="flex gap-2">
                            <input
                                name="reply"
                                placeholder="Type a reply to the desk staff..."
                                class="h-11 flex-1 rounded-xl border border-slate-200/90 bg-slate-50/70 px-3.5 text-sm text-slate-900 outline-none transition focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15"
                            >
                            <button
                                type="submit"
                                class="inline-flex h-11 items-center justify-center rounded-xl bg-desk-teal px-5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-600 sm:text-sm"
                            >
                                Send Reply
                            </button>
                        </div>
                    </form>
                @else
                    <div class="border-t border-slate-100 p-4 text-center text-xs font-medium text-slate-400 bg-slate-50 rounded-b-3xl">
                        This inquiry case is closed. Submit a new ticket on the left to re-open a thread.
                    </div>
                @endif
            @else
                <div class="flex min-h-[28rem] flex-col items-center justify-center p-8 text-center">
                    <span class="flex size-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                        @include('partials.desk.icon', ['name' => 'support', 'class' => 'size-7'])
                    </span>
                    <h3 class="mt-3 text-base font-bold text-slate-900">Select a ticket</h3>
                    <p class="mt-1 max-w-sm text-xs text-slate-500">
                        Select a ticket on the left to inspect conversation history or open a new inquiry.
                    </p>
                </div>
            @endif
        </section>
    </div>
</x-desk-page>
@endsection
