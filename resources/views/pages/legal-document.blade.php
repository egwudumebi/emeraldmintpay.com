@extends('layouts.app')

@section('title', $document['title'].' — Emerald Mint')

@php
    $tabs = [
        'terms' => ['Terms of Service', route('legal.terms')],
        'privacy' => ['Privacy Policy', route('legal.privacy')],
        'fees' => ['Fee Schedule', route('legal.fees')],
    ];
@endphp

@section('content')
<div class="min-h-screen bg-[#F5F6F8] text-slate-800">
    <div class="print:hidden">@include('partials.landing.nav', ['navSolid' => true])</div>

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-6xl px-6 pt-10 lg:px-8">
            <nav class="flex items-center gap-2 text-xs text-slate-500 print:hidden" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-slate-900">Home</a>
                <span aria-hidden="true">/</span>
                <span>Legal</span>
                <span aria-hidden="true">/</span>
                <span class="font-semibold text-slate-700" aria-current="page">{{ $document['title'] }}</span>
            </nav>

            <div class="mt-6 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <p class="text-xs font-bold tracking-[0.18em] text-emerald-700 uppercase">Emerald Mint Pay · Legal</p>
                    <h1 class="mt-3 text-4xl font-bold tracking-tight text-slate-900 sm:text-[2.75rem]">{{ $document['title'] }}</h1>
                    <p class="mt-4 text-base leading-relaxed text-slate-600">{{ $document['summary'] }}</p>
                </div>
                <div class="flex shrink-0 gap-2 print:hidden">
                    <button type="button" onclick="window.print()" class="inline-flex h-10 items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        @include('partials.desk.icon', ['name' => 'printer', 'class' => 'size-4'])
                        Print
                    </button>
                    <a href="{{ route('legal.download', $document['key']) }}" class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#0B3B2E] px-4 text-sm font-semibold text-white transition hover:bg-[#0E4D3C]">
                        @include('partials.desk.icon', ['name' => 'download', 'class' => 'size-4'])
                        Download PDF
                    </a>
                </div>
            </div>

            <dl class="mt-8 grid grid-cols-2 gap-x-8 gap-y-3 border-t border-slate-200 py-5 text-sm sm:grid-cols-4">
                <div>
                    <dt class="text-xs text-slate-500">Effective date</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $effectiveDate->format('F j, Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Version</dt>
                    <dd class="mt-0.5 font-mono font-semibold text-slate-900">{{ $version }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Applies to</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">Personal and business accounts</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Sections</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ count($document['sections']) }}</dd>
                </div>
            </dl>

            <nav class="-mb-px flex gap-6 overflow-x-auto text-sm print:hidden" aria-label="Legal documents">
                @foreach ($tabs as $key => [$label, $href])
                    <a href="{{ $href }}" @if ($key === $document['key']) aria-current="page" @endif @class([
                        'border-b-2 pb-3 font-semibold whitespace-nowrap transition',
                        'border-emerald-700 text-slate-900' => $key === $document['key'],
                        'border-transparent text-slate-500 hover:text-slate-800' => $key !== $document['key'],
                    ])>{{ $label }}</a>
                @endforeach
                <a href="{{ route('legal.cookies') }}" class="border-b-2 border-transparent pb-3 font-semibold whitespace-nowrap text-slate-500 transition hover:text-slate-800">Cookie Settings</a>
            </nav>
        </div>
    </header>

    <div class="mx-auto grid max-w-6xl gap-10 px-6 py-10 lg:grid-cols-[15rem_minmax(0,1fr)] lg:px-8">
        <aside class="print:hidden">
            <nav class="lg:sticky lg:top-28" aria-label="On this page">
                <p class="text-xs font-bold tracking-[0.14em] text-slate-500 uppercase">On this page</p>
                <ol class="mt-3 space-y-0.5 border-l border-slate-200 text-sm">
                    @foreach ($document['sections'] as $section)
                        <li>
                            <a href="#{{ $section['id'] }}" data-toc-link="{{ $section['id'] }}" class="-ml-px flex gap-2 border-l-2 border-transparent py-1.5 pl-4 text-slate-600 transition hover:border-slate-400 hover:text-slate-900">
                                <span class="w-4 shrink-0 text-slate-400 tabular-nums">{{ $loop->iteration }}.</span>
                                <span>{{ $section['heading'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>
        </aside>

        <article class="min-w-0 rounded-xl border border-slate-200 bg-white px-6 py-8 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:px-10 sm:py-10 print:border-0 print:p-0 print:shadow-none">
            <div class="mb-8 flex gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3.5 text-sm leading-relaxed text-amber-900">
                @include('partials.desk.icon', ['name' => 'help', 'class' => 'mt-0.5 size-5 text-amber-600'])
                <p><strong class="font-semibold">Important:</strong> Emerald Mint Pay is a financial technology platform, not a bank. Balances are not bank deposits and are not FDIC insured.</p>
            </div>

            @foreach ($document['sections'] as $section)
                <section id="{{ $section['id'] }}" class="scroll-mt-28 border-t border-slate-100 py-7 first-of-type:border-0 first-of-type:pt-0">
                    <h2 class="flex gap-3 text-lg font-bold text-slate-900">
                        <span class="text-emerald-700 tabular-nums">{{ $loop->iteration }}.</span>
                        <span>{{ $section['heading'] }}</span>
                    </h2>
                    <div class="mt-3 space-y-3 text-[15px] leading-7 text-slate-700">
                        @foreach ($section['paragraphs'] ?? [] as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach

                        @if (! empty($section['items']))
                            <ol class="space-y-2">
                                @foreach ($section['items'] as $item)
                                    <li class="flex gap-3">
                                        <span class="w-9 shrink-0 text-sm text-slate-400 tabular-nums">{{ $loop->parent->iteration }}.{{ $loop->iteration }}</span>
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @endif

                        @if (! empty($section['table']))
                            <div class="overflow-x-auto rounded-lg border border-slate-200">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-slate-50 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                                        <tr>
                                            @foreach ($section['table']['columns'] as $column)
                                                <th scope="col" @class(['px-4 py-3', 'text-right' => $loop->last])>{{ $column }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($section['table']['rows'] as $row)
                                            <tr class="even:bg-slate-50/50">
                                                @foreach ($row as $cell)
                                                    <td @class(['px-4 py-3', 'font-medium text-slate-900' => $loop->first, 'text-right font-mono font-semibold whitespace-nowrap text-slate-900 tabular-nums' => $loop->last && ! $loop->first])>{{ $cell }}</td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach

            <footer class="mt-4 flex flex-col gap-4 rounded-lg bg-slate-50 px-5 py-4 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between print:hidden">
                <p>Questions about this document? Our team is here to help.</p>
                <a href="{{ auth()->check() ? route('desk.support') : route('login') }}" class="inline-flex items-center gap-1.5 font-semibold text-emerald-700 hover:text-emerald-800">
                    Contact support
                    @include('partials.desk.icon', ['name' => 'arrow-right', 'class' => 'size-4'])
                </a>
            </footer>
            <p class="mt-6 hidden text-xs text-slate-500 print:block">{{ $document['title'] }} · Version {{ $version }} · Effective {{ $effectiveDate->format('F j, Y') }} · Printed {{ now()->format('F j, Y') }}</p>
        </article>
    </div>

    <div class="print:hidden">@include('partials.landing.footer')</div>
</div>
@endsection

@push('scripts')
    <script>
        (() => {
            const links = new Map([...document.querySelectorAll('[data-toc-link]')].map((link) => [link.dataset.tocLink, link]));

            if (!('IntersectionObserver' in window) || links.size === 0) {
                return;
            }

            const setActive = (id) => links.forEach((link, key) => {
                const active = key === id;
                link.classList.toggle('border-emerald-700', active);
                link.classList.toggle('text-slate-900', active);
                link.classList.toggle('font-semibold', active);
                link.classList.toggle('text-slate-600', !active);
            });

            const observer = new IntersectionObserver((entries) => {
                const visible = entries.filter((entry) => entry.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);

                if (visible[0]) {
                    setActive(visible[0].target.id);
                }
            }, { rootMargin: '-120px 0px -60% 0px' });

            links.forEach((_, id) => {
                const section = document.getElementById(id);

                if (section) {
                    observer.observe(section);
                }
            });
        })();
    </script>
@endpush
