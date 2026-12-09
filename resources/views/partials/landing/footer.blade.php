<footer id="company" class="bg-[#e9e6dd] text-[#1c1c1a]">
    <div class="mx-auto grid max-w-6xl gap-12 px-6 py-16 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.15fr)_repeat(3,minmax(0,0.7fr))] lg:gap-10 lg:px-8 lg:py-20">
        <div class="sm:col-span-2 lg:col-span-1">
            <p class="text-[11px] font-semibold tracking-[0.18em] text-[#1c1c1a]/45 uppercase">Stay up to date</p>
            <h2 class="mt-3 max-w-sm text-3xl leading-[1.05] font-extrabold tracking-tight">
                Sign up for email updates from Emerald Mint Bank
            </h2>
            <form class="mt-6 flex max-w-md flex-col gap-3 sm:flex-row sm:items-center" method="POST" action="{{ route('updates.store') }}">
                @csrf
                <label class="sr-only" for="footer-email">Email address</label>
                <input
                    id="footer-email"
                    name="email"
                    type="email"
                    placeholder="Email address"
                    class="h-12 w-full rounded-full border border-black/10 bg-white px-5 text-sm text-[#1c1c1a] outline-none placeholder:text-[#1c1c1a]/40 focus:border-[#0b8f5b]"
                >
                <button type="submit" class="h-12 shrink-0 rounded-full bg-[#0b8f5b] px-6 text-xs font-bold tracking-[0.14em] text-white uppercase transition hover:bg-[#087a4d]">
                    Submit
                </button>
            </form>
            @error('email')
                <p class="mt-3 text-xs text-[#9b2c2c]">{{ $message }}</p>
            @enderror
            @if (session('newsletter'))
                <p class="mt-3 text-xs text-[#0b8f5b]">{{ session('newsletter') }}</p>
            @endif
            <p class="mt-3 text-xs text-[#1c1c1a]/45">Unsubscribe at any time. We respect your inbox and never share your email.</p>
        </div>

        <nav aria-label="Core products">
            <h2 class="text-[11px] font-semibold tracking-[0.18em] text-[#1c1c1a]/45 uppercase">Core Products</h2>
            <ul class="mt-4 flex flex-col gap-3 text-sm font-medium">
                <li><a href="{{ route('banking') }}" class="transition hover:text-[#0b8f5b]">USD Checking</a></li>
                <li><a href="{{ route('yields') }}" class="transition hover:text-[#0b8f5b]">Crypto Yields</a></li>
                <li><a href="{{ route('convert') }}" class="transition hover:text-[#0b8f5b]">Spot Swaps</a></li>
                <li><a href="{{ route('cards') }}" class="transition hover:text-[#0b8f5b]">Corporate Cards</a></li>
            </ul>
        </nav>

        <nav aria-label="Safety and resources">
            <h2 class="text-[11px] font-semibold tracking-[0.18em] text-[#1c1c1a]/45 uppercase">Safety &amp; Resources</h2>
            <ul class="mt-4 flex flex-col gap-3 text-sm font-medium">
                <li><a href="{{ route('security') }}" class="transition hover:text-[#0b8f5b]">Security Center</a></li>
                <li><a href="{{ route('whitepaper') }}" class="transition hover:text-[#0b8f5b]">Whitepaper</a></li>
                <li><a href="{{ route('developers') }}" class="transition hover:text-[#0b8f5b]">API Docs</a></li>
                <li><a href="{{ route('status') }}" class="transition hover:text-[#0b8f5b]">Live Status</a></li>
            </ul>
        </nav>

        <nav aria-label="Legal and compliance">
            <h2 class="text-[11px] font-semibold tracking-[0.18em] text-[#1c1c1a]/45 uppercase">Legal &amp; Compliance</h2>
            <ul class="mt-4 flex flex-col gap-3 text-sm font-medium">
                <li><a href="{{ route('legal.terms') }}" class="transition hover:text-[#0b8f5b]">Terms of Service</a></li>
                <li><a href="{{ route('legal.privacy') }}" class="transition hover:text-[#0b8f5b]">Privacy Policy</a></li>
                <li><a href="{{ route('legal.fees') }}" class="transition hover:text-[#0b8f5b]">Fee Schedule</a></li>
                <li><a href="{{ route('legal.cookies') }}" class="transition hover:text-[#0b8f5b]">Cookie Settings</a></li>
            </ul>
        </nav>
    </div>

    <div class="border-t border-black/10">
        <div class="mx-auto flex max-w-6xl flex-col gap-4 px-6 py-6 text-xs text-[#1c1c1a]/50 sm:flex-row sm:items-center sm:justify-between lg:px-8">
            <div class="max-w-3xl space-y-2 leading-relaxed">
                <p>&copy; {{ now()->year }} Emerald Mint Pay. All rights reserved.</p>
                <p>Digital assets are volatile and can lose value. Emerald Mint Pay is a financial technology platform, not a bank. Balances are not bank deposits and are not FDIC insured. Crypto services are subject to market risk.</p>
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('company') }}" class="transition hover:text-[#1c1c1a]" aria-label="Emerald Mint on X">
                    <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M14.7 10.3 22 2h-2.2l-6.2 7.1L8.8 2H2l7.7 11.1L2 22h2.2l6.8-7.8L15.2 22H22l-7.3-11.7Zm-2.4 2.8-.8-1.1L5.1 3.5h2.7l5 7.2.8 1.1 6.5 9.2h-2.7l-5.1-7.9Z" />
                    </svg>
                </a>
                <a href="{{ route('company') }}" class="transition hover:text-[#1c1c1a]" aria-label="Emerald Mint on LinkedIn">
                    <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M6.5 9H4V20h2.5V9ZM5.2 4A1.6 1.6 0 1 0 5.2 7.2 1.6 1.6 0 0 0 5.2 4ZM20 20h-2.5v-5.6c0-1.6-.6-2.6-2-2.6-1 0-1.6.7-1.9 1.4-.1.2-.1.6-.1.9V20H11V9h2.4v1.5c.4-.7 1.3-1.8 3.2-1.8 2.3 0 4 1.5 4 4.8V20Z" />
                    </svg>
                </a>
                <span class="text-[11px] font-semibold tracking-[0.14em] uppercase">Emerald Mint</span>
            </div>
        </div>
    </div>

    <div class="h-[clamp(5.75rem,15vw,11.5rem)] overflow-hidden">
        <p class="text-[clamp(8.75rem,24vw,20rem)] leading-[0.74] font-extrabold tracking-[-0.065em] whitespace-nowrap text-white lowercase select-none">
            Emerald Mint Bank
        </p>
    </div>
</footer>
