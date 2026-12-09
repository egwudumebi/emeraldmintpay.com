@extends('layouts.app')

@section('title', 'Platform Fees & Crypto Network Costs — Platform Operations')

@section('content')
<x-desk-page title="Fee Schedule &amp; Network Costs" lede="Configure live cryptocurrency network processing fees and inspect platform statutory fee schedules.">
    @include('partials.desk.flash')

    <div class="space-y-8">
        {{-- Customizable Crypto Network Fees Card --}}
        <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="flex size-7 items-center justify-center rounded-lg bg-desk-navy text-emerald-300 text-xs font-black">
                            ⚙️
                        </span>
                        <h2 class="text-xl font-black text-slate-900">Customizable Crypto Network Fees</h2>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Set the fee deducted per deposit rail when users top up their book. Updates apply immediately across all client desks.
                    </p>
                </div>

                <span class="rounded-full bg-emerald-50 px-3 py-1 font-mono text-xs font-bold text-emerald-800 ring-1 ring-emerald-200/80">
                    Live Client Sync
                </span>
            </div>

            <form method="POST" action="{{ route('operations.fees.crypto') }}" class="mt-6 space-y-6">
                @csrf

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($networkFees as $key => $feeData)
                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 transition hover:bg-white hover:border-slate-300">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs font-black text-slate-900">{{ $feeData['currency'] }}</span>
                                <span class="rounded-md bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700">{{ $feeData['network'] }}</span>
                            </div>

                            <div class="mt-3">
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Fee Amount</label>
                                <div class="relative mt-1">
                                    <input
                                        type="number"
                                        step="any"
                                        min="0"
                                        name="fees[{{ $key }}]"
                                        value="{{ $feeData['fee'] }}"
                                        class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 pr-14 font-mono text-sm font-bold text-slate-900 outline-none focus:border-desk-teal focus:ring-4 focus:ring-desk-teal/15"
                                        required
                                    >
                                    <span class="absolute inset-y-0 right-3 flex items-center font-mono text-xs font-bold text-slate-400">
                                        {{ $feeData['unit'] }}
                                    </span>
                                </div>
                            </div>

                            <p class="mt-2 text-[11px] text-slate-400 leading-normal">{{ $feeData['note'] }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="submit"
                        class="inline-flex h-11 items-center justify-center rounded-xl bg-desk-teal px-6 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600"
                    >
                        Save &amp; Update Network Fees
                    </button>
                </div>
            </form>
        </div>

        {{-- Statutory Platform Fee Schedule Card --}}
        <div class="rounded-3xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5">
                <div>
                    <h2 class="text-xl font-black text-slate-900">Standard Platform Fee Schedule</h2>
                    <p class="text-xs text-slate-500">Statutory institutional transaction fees and foreign exchange margins</p>
                </div>

                <span class="rounded-full bg-slate-100 px-3 py-1 font-mono text-xs font-bold text-slate-600">
                    Schedule Version {{ $feeVersion }}
                </span>
            </div>

            <div class="mt-6 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase tracking-wider text-[10px]">
                            <th class="pb-3 font-extrabold">Service / Operation</th>
                            <th class="pb-3 font-extrabold">Tier / Channel</th>
                            <th class="pb-3 font-extrabold text-right">Fee Rate</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($feeSchedule as $service => $fee)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 pr-3 font-bold text-slate-900">{{ $service }}</td>
                                <td class="py-3.5 px-3 text-slate-600">Standard Desk Operations</td>
                                <td class="py-3.5 pl-3 text-right font-mono font-bold text-slate-900">{{ $fee }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-desk-page>
@endsection
