@props([
    'title',
    'icon',
])

<article {{ $attributes->merge(['class' => 'group rounded-3xl border border-white/[0.07] bg-[#0B1512] p-6 transition duration-300 hover:-translate-y-0.5 hover:border-[#10B981]/30']) }} data-reveal>
    <span class="inline-flex size-11 items-center justify-center rounded-2xl border border-[#10B981]/25 bg-[#10B981]/10 text-[#34D399] transition group-hover:bg-[#10B981]/20">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" /></svg>
    </span>
    <h3 class="mt-5 text-base font-semibold text-white">{{ $title }}</h3>
    <div class="mt-2 text-sm leading-relaxed text-silver/65">{{ $slot }}</div>
</article>
