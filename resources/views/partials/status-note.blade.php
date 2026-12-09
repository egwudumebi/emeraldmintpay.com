<p class="mt-4 text-sm leading-relaxed text-silver/70">
    <span class="font-semibold text-white">{{ $line['name'] }} · {{ $line['state'] }}.</span>
    {{ $line['detail'] }}
    <a href="{{ route('status') }}" class="font-semibold text-mint hover:text-neon">Live Status</a>
</p>
