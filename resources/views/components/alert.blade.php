@props([
    'type' => 'success',
    'title' => null,
    'messages' => [],
    'theme' => 'dark',
    'dismissible' => true,
])

@php
    $isError = $type === 'error';
    $styles = [
        'dark' => [
            'success' => ['box' => 'border-[#10B981]/30 bg-[#0B1F18]', 'icon' => 'bg-[#10B981]/15 text-[#34D399] ring-[#10B981]/30', 'title' => 'text-white', 'body' => 'text-silver/75', 'bar' => 'bg-[#10B981]'],
            'error' => ['box' => 'border-rose-400/30 bg-[#1F0E12]', 'icon' => 'bg-rose-500/15 text-rose-300 ring-rose-400/30', 'title' => 'text-white', 'body' => 'text-rose-100/80', 'bar' => 'bg-rose-400'],
            'warning' => ['box' => 'border-amber-400/30 bg-[#1F1A0B]', 'icon' => 'bg-amber-400/15 text-amber-300 ring-amber-400/30', 'title' => 'text-white', 'body' => 'text-amber-50/80', 'bar' => 'bg-amber-400'],
            'info' => ['box' => 'border-sky-400/30 bg-[#0B1620]', 'icon' => 'bg-sky-400/15 text-sky-300 ring-sky-400/30', 'title' => 'text-white', 'body' => 'text-sky-50/80', 'bar' => 'bg-sky-400'],
        ],
        'light' => [
            'success' => ['box' => 'border-emerald-200 bg-emerald-50', 'icon' => 'bg-emerald-100 text-emerald-600 ring-emerald-200', 'title' => 'text-emerald-950', 'body' => 'text-emerald-800', 'bar' => 'bg-emerald-500'],
            'error' => ['box' => 'border-rose-200 bg-rose-50', 'icon' => 'bg-rose-100 text-rose-600 ring-rose-200', 'title' => 'text-rose-950', 'body' => 'text-rose-800', 'bar' => 'bg-rose-500'],
            'warning' => ['box' => 'border-amber-200 bg-amber-50', 'icon' => 'bg-amber-100 text-amber-600 ring-amber-200', 'title' => 'text-amber-950', 'body' => 'text-amber-800', 'bar' => 'bg-amber-500'],
            'info' => ['box' => 'border-sky-200 bg-sky-50', 'icon' => 'bg-sky-100 text-sky-600 ring-sky-200', 'title' => 'text-sky-950', 'body' => 'text-sky-800', 'bar' => 'bg-sky-500'],
        ],
    ][$theme][$type];
    $icons = [
        'success' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'error' => 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z',
        'warning' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z',
        'info' => 'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z',
    ];
    $messages = collect($messages)->filter()->values();
@endphp

<div
    {{ $attributes->merge(['class' => 'alert-in relative mb-5 flex items-start gap-3 overflow-hidden rounded-2xl border py-3.5 pr-3 pl-4 shadow-[0_12px_30px_-12px_rgba(0,0,0,0.5)] '.$styles['box']]) }}
    role="{{ $isError ? 'alert' : 'status' }}"
    aria-live="{{ $isError ? 'assertive' : 'polite' }}"
    @if ($dismissible) data-dismissible @endif
>
    <span class="absolute inset-y-0 left-0 w-1 {{ $styles['bar'] }}" aria-hidden="true"></span>
    <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full ring-1 {{ $styles['icon'] }}">
        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$type] }}" /></svg>
    </span>
    <div class="min-w-0 flex-1 pt-1 text-sm">
        @if ($title)
            <p class="font-bold {{ $styles['title'] }}">{{ $title }}</p>
        @endif
        @if ($messages->count() === 1)
            <p @class(['leading-relaxed', $styles['body'], 'mt-0.5' => $title, 'font-medium' => ! $title])>{{ $messages->first() }}</p>
        @elseif ($messages->count() > 1)
            <ul class="mt-1.5 space-y-1 {{ $styles['body'] }}">
                @foreach ($messages as $message)
                    <li class="flex gap-2 leading-relaxed"><span class="mt-2 size-1 shrink-0 rounded-full bg-current opacity-70"></span>{{ $message }}</li>
                @endforeach
            </ul>
        @endif
        {{ $slot }}
    </div>
    @if ($dismissible)
        <button type="button" data-dismiss class="inline-flex size-7 shrink-0 items-center justify-center rounded-full opacity-60 transition hover:bg-current/10 hover:opacity-100 {{ $styles['body'] }}" aria-label="Dismiss">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18" /></svg>
        </button>
    @endif
</div>
