@extends('layouts.app')

@section('title', 'Platform Audit Log — Platform Operations')

@section('content')
<x-desk-page title="Platform Audit Log" lede="Real-time immutable activity trail across all users, card applications, deposits, and staff actions.">
    @include('partials.desk.flash')

    {{-- Top Metrics --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Total Platform Events</p>
            <p class="mt-2 font-mono text-2xl font-black text-slate-900">{{ number_format($totalEvents) }}</p>
            <p class="mt-1 text-xs text-slate-500">All recorded user &amp; admin actions</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Showing Latest</p>
            <p class="mt-2 font-mono text-2xl font-black text-emerald-600">{{ $events->count() }}</p>
            <p class="mt-1 text-xs text-slate-500">Live chronological stream</p>
        </div>

        <div class="rounded-3xl border border-slate-200/90 bg-white p-5 shadow-xs">
            <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Integrity</p>
            <div class="mt-2 flex items-center gap-2">
                <span class="size-2 rounded-full bg-emerald-500"></span>
                <p class="text-base font-extrabold text-slate-900">Append-Only Ledger</p>
            </div>
            <p class="mt-1 text-xs text-slate-500">Every action is permanently logged</p>
        </div>
    </div>

    {{-- Audit Table Card --}}
    <section class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-black text-slate-900">Global Audit Stream</h2>
                <p class="text-xs text-slate-500">Filter by category or search by user, TXID, or action</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input
                    type="search"
                    id="audit-search"
                    placeholder="Search user, TXID, summary..."
                    class="h-9 w-60 rounded-xl border border-slate-200 bg-slate-50 px-3 text-xs text-slate-900 outline-none focus:border-desk-teal focus:bg-white"
                >
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2" id="audit-filter-pills">
            @foreach (['all' => 'All Events', 'card' => 'Cards', 'deposit' => 'Deposits', 'payment' => 'Payments', 'book' => 'Account & Credit', 'screening' => 'Compliance'] as $key => $label)
                <button
                    type="button"
                    data-audit-filter="{{ $key }}"
                    class="audit-filter-btn rounded-full px-3.5 py-1.5 text-xs font-bold transition {{ $key === 'all' ? 'bg-desk-navy text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="mt-5 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-[10px] tracking-wider text-slate-400 uppercase">
                        <th class="pb-3 font-extrabold">Event ID</th>
                        <th class="pb-3 font-extrabold">Action</th>
                        <th class="pb-3 font-extrabold">Actor</th>
                        <th class="pb-3 font-extrabold">Account / Subject</th>
                        <th class="pb-3 font-extrabold">Summary</th>
                        <th class="pb-3 font-extrabold text-right">Timestamp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="audit-table-body">
                    @forelse ($events as $event)
                        @php
                            $actionVal = $event->action?->value ?? 'other';
                            $category = explode('.', $actionVal)[0] ?? 'other';
                            if (in_array($category, ['application', 'identity', 'terms'], true)) {
                                $category = 'screening';
                            } elseif ($category === 'purchase') {
                                $category = 'card';
                            } elseif ($category === 'ledger') {
                                $category = 'book';
                            }
                        @endphp
                        <tr class="audit-row hover:bg-slate-50/70 transition" data-category="{{ $category }}" data-search="{{ strtolower(($event->actor?->name ?? '').' '.($event->subject?->name ?? '').' '.($event->subject?->email ?? '').' '.$event->summary.' '.($event->action?->label() ?? '')) }}">
                            <td class="py-3 pr-3 font-mono font-bold text-slate-500">#AUD-{{ str_pad((string) $event->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td class="py-3 px-3">
                                <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-700">
                                    {{ $event->action?->label() ?? $actionVal }}
                                </span>
                            </td>
                            <td class="py-3 px-3">
                                <p class="font-bold text-slate-900">{{ $event->actor?->name ?? 'System' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $event->actor?->staff ? 'Staff / Admin' : 'Client' }}</p>
                            </td>
                            <td class="py-3 px-3">
                                <p class="font-semibold text-slate-800">{{ $event->subject?->name ?? 'Platform' }}</p>
                                <p class="text-[11px] text-slate-400">{{ $event->subject?->email }}</p>
                            </td>
                            <td class="py-3 px-3 text-slate-700 max-w-md">{{ $event->summary }}</td>
                            <td class="py-3 pl-3 text-right font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                {{ $event->created_at?->format('M j, Y g:i A') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">No audit events recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let activeFilter = 'all';
            const searchInput = document.getElementById('audit-search');
            const rows = document.querySelectorAll('.audit-row');

            function applyFilters() {
                const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
                rows.forEach(function (row) {
                    const cat = row.getAttribute('data-category');
                    const text = row.getAttribute('data-search') || '';
                    const matchesCat = activeFilter === 'all' || cat === activeFilter;
                    const matchesSearch = !query || text.includes(query);
                    row.style.display = (matchesCat && matchesSearch) ? '' : 'none';
                });
            }

            document.querySelectorAll('.audit-filter-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    activeFilter = this.getAttribute('data-audit-filter');
                    document.querySelectorAll('.audit-filter-btn').forEach(function (b) {
                        if (b.getAttribute('data-audit-filter') === activeFilter) {
                            b.className = 'audit-filter-btn rounded-full px-3.5 py-1.5 text-xs font-bold transition bg-desk-navy text-white';
                        } else {
                            b.className = 'audit-filter-btn rounded-full px-3.5 py-1.5 text-xs font-bold transition bg-slate-100 text-slate-600 hover:bg-slate-200';
                        }
                    });
                    applyFilters();
                });
            });

            if (searchInput) {
                searchInput.addEventListener('input', applyFilters);
            }
        });
    </script>
</x-desk-page>
@endsection

