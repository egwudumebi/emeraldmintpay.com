@extends('layouts.app')

@section('title', 'Agreements — Emerald Mint')

@php
    $account = auth()->user();
    $documents = collect(\App\LegalDocuments::KEYS)->map(fn (string $key): array => \App\LegalDocuments::find($key));
    $routes = ['terms' => route('legal.terms'), 'privacy' => route('legal.privacy'), 'fees' => route('legal.fees')];
    $effective = \App\LegalDocuments::effectiveDate()->format('F j, Y');
@endphp

@section('content')
<x-desk-page title="Agreements" :lede="$acceptance
    ? 'Your current account agreements, with copies you can read, print or download at any time.'
    : 'Before you can use your account, please review and accept the agreements below.'">
    @include('partials.desk.flash')

    <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
        <div class="space-y-6 lg:col-span-8">
            @if ($acceptance)
                <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-emerald-200 bg-gradient-to-r from-emerald-50 to-white p-5">
                    <div class="flex items-center gap-4">
                        <span class="inline-flex size-12 items-center justify-center rounded-full bg-emerald-100 text-desk-teal ring-4 ring-emerald-50">
                            @include('partials.desk.icon', ['name' => 'shield', 'class' => 'size-6'])
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">You're all set</h2>
                            <p class="text-sm text-slate-600">You accepted version {{ $version }} on {{ $acceptance->accepted_at?->format('F j, Y \a\t g:i A') }}.</p>
                        </div>
                    </div>
                    <a href="{{ route('desk') }}" class="inline-flex h-10 items-center gap-2 rounded-xl bg-desk-teal px-4 text-sm font-semibold text-white transition hover:bg-[#17b889]">
                        Go to dashboard
                        @include('partials.desk.icon', ['name' => 'arrow-right', 'class' => 'size-4'])
                    </a>
                </section>
            @endif

            <form method="POST" action="{{ route('desk.agreements.store') }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]" data-consent-form>
                @csrf
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Account agreements</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Version {{ $version }} · Effective {{ $effective }}</p>
                    </div>
                    @unless ($acceptance)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 ring-1 ring-amber-200">
                            <span class="size-1.5 animate-pulse rounded-full bg-amber-500"></span>
                            <span data-consent-count>0</span>&nbsp;of {{ $documents->count() }} accepted
                        </span>
                    @endunless
                </div>

                <ul class="divide-y divide-slate-100">
                    @foreach ($documents as $document)
                        <li class="px-6 py-5">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                                    @include('partials.desk.icon', ['name' => 'document', 'class' => 'size-5'])
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <h3 class="text-sm font-bold text-slate-900">{{ $document['title'] }}</h3>
                                        <div class="flex items-center gap-2">
                                            <a href="{{ $routes[$document['key']] }}" target="_blank" rel="noopener" class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                                                Read
                                                @include('partials.desk.icon', ['name' => 'external', 'class' => 'size-3.5'])
                                            </a>
                                            <a href="{{ route('legal.download', $document['key']) }}" class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                                                @include('partials.desk.icon', ['name' => 'download', 'class' => 'size-3.5'])
                                                PDF
                                            </a>
                                        </div>
                                    </div>
                                    <p class="mt-1 text-sm leading-relaxed text-slate-500">{{ $document['summary'] }}</p>

                                    @if ($acceptance)
                                        <p class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                                            @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-4'])
                                            Accepted
                                        </p>
                                    @else
                                        <label class="mt-3 flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-desk-teal/50 has-[:checked]:border-desk-teal has-[:checked]:bg-emerald-50/60">
                                            <input type="checkbox" name="{{ $document['key'] }}" value="1" data-consent-checkbox class="mt-0.5 size-4 shrink-0 cursor-pointer rounded border-slate-300 accent-desk-teal" @checked(old($document['key']))>
                                            <span class="text-sm text-slate-700">I have read and agree to the <strong class="font-semibold text-slate-900">{{ $document['title'] }}</strong>.</span>
                                        </label>
                                        @error($document['key'])
                                            <p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @unless ($acceptance)
                    <div class="space-y-4 border-t border-slate-100 bg-slate-50/70 px-6 py-5">
                        <p class="text-xs leading-relaxed text-slate-500">
                            By selecting <strong class="text-slate-700">I agree and continue</strong>, you agree that your electronic acceptance has the same effect as a handwritten signature, and that you consent to receive these agreements and future updates electronically. We record the date and time of your acceptance.
                        </p>
                        <button type="submit" data-consent-submit class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-desk-teal px-6 text-sm font-bold text-white transition hover:bg-[#17b889] disabled:cursor-not-allowed disabled:bg-slate-300">
                            @include('partials.desk.icon', ['name' => 'check', 'class' => 'size-4'])
                            I agree and continue
                        </button>
                    </div>
                @endunless
            </form>
        </div>

        <aside class="space-y-5 lg:col-span-4">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="bg-gradient-to-br from-desk-navy to-[#0c2f2a] p-5 text-white">
                    <p class="text-[10px] font-bold tracking-[0.16em] text-emerald-300 uppercase">Acceptance record</p>
                    <p class="mt-1 text-base font-bold">{{ $account?->name }}</p>
                    <p class="text-xs text-slate-300">{{ $account?->email }}</p>
                </div>
                <dl class="divide-y divide-slate-100 px-5 text-sm">
                    <div class="flex items-center justify-between gap-3 py-3">
                        <dt class="text-slate-500">Status</dt>
                        <dd @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $acceptance, 'bg-amber-50 text-amber-700' => ! $acceptance])>
                            {{ $acceptance ? 'Accepted' : 'Awaiting acceptance' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-3">
                        <dt class="text-slate-500">Account type</dt>
                        <dd class="font-semibold text-slate-900">{{ $account?->entity->label() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 py-3">
                        <dt class="text-slate-500">Version</dt>
                        <dd class="font-mono font-semibold text-slate-900">{{ $version }}</dd>
                    </div>
                    @if ($acceptance)
                        <div class="flex items-center justify-between gap-3 py-3">
                            <dt class="text-slate-500">Accepted on</dt>
                            <dd class="text-right font-semibold text-slate-900">{{ $acceptance->accepted_at?->format('M j, Y · g:i A') }}</dd>
                        </div>
                    @endif
                </dl>
                <p class="border-t border-slate-100 bg-slate-50/70 px-5 py-4 text-xs leading-relaxed text-slate-500">Your acceptance is recorded in your account's audit trail. You'll be asked to accept again if these agreements change.</p>
            </div>
        </aside>
    </div>
</x-desk-page>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-consent-form]');
            const boxes = [...(form?.querySelectorAll('[data-consent-checkbox]') ?? [])];
            const submit = form?.querySelector('[data-consent-submit]');
            const count = form?.querySelector('[data-consent-count]');

            if (!submit || boxes.length === 0) {
                return;
            }

            const sync = () => {
                const accepted = boxes.filter((box) => box.checked).length;
                submit.disabled = accepted < boxes.length;

                if (count) {
                    count.textContent = accepted;
                }
            };

            boxes.forEach((box) => box.addEventListener('change', sync));
            sync();
        })();
    </script>
@endpush
