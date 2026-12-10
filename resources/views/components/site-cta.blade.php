@props([
    'title',
    'body' => null,
])

<section class="relative mt-20 overflow-hidden rounded-3xl border border-[#10B981]/20 bg-gradient-to-br from-[#0d2019] to-[#08130f] px-8 py-12 text-center sm:px-12" data-reveal>
    <div class="pointer-events-none absolute -top-24 left-1/2 h-56 w-[36rem] -translate-x-1/2 rounded-full bg-[#10B981]/15 blur-3xl" aria-hidden="true"></div>
    <h2 class="relative font-display text-5xl tracking-wide text-white uppercase sm:text-6xl">{{ $title }}</h2>
    @if ($body)
        <p class="relative mx-auto mt-4 max-w-xl text-base text-silver/70">{{ $body }}</p>
    @endif
    <div class="relative mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
        {{ $slot }}
    </div>
</section>
