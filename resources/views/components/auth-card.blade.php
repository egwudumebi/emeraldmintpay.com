@props(['title', 'subtitle', 'wide' => false])

<div class="relative min-h-screen bg-black text-white" data-select-theme="dark">
    @include('partials.landing.nav', ['navSolid' => true])

    <div class="relative min-h-[calc(100vh-4.5rem)]">
        <img
            src="{{ asset('images/auth-panel.jpg') }}"
            alt=""
            class="absolute inset-x-0 top-0 h-[42vh] w-full object-cover object-[center_22%] lg:inset-y-0 lg:h-full lg:w-[68%]"
        >
        <div class="auth-screen pointer-events-none absolute inset-0"></div>
        <div class="auth-wash pointer-events-none absolute inset-x-0 top-0 h-[42vh] lg:inset-y-0 lg:h-full lg:w-[42%]"></div>

        <div class="relative grid min-h-[calc(100vh-4.5rem)] pt-[34vh] lg:grid-cols-2 lg:pt-0">
            <div class="pointer-events-none hidden items-end px-10 pb-12 lg:flex">
                <p class="max-w-sm text-3xl leading-tight font-extrabold tracking-tight text-white drop-shadow-[0_8px_24px_rgba(0,0,0,0.45)]">
                    Private banking, with the agility of mint.
                </p>
            </div>

            <main class="flex items-center justify-center px-6 py-10 sm:px-10 lg:px-16 lg:py-14">
            <div @class(['w-full', 'max-w-2xl' => $wide, 'max-w-md' => ! $wide])>
                <p class="text-[11px] font-semibold tracking-[0.18em] text-mint uppercase">Emerald Mint</p>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-white">{{ $title }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-silver/70">{{ $subtitle }}</p>

                <div class="mt-8">
                    @if ($errors->any())
                        <div class="mb-5 rounded-2xl border border-rose-400/40 bg-rose-950/70 px-4 py-3.5 text-xs text-rose-100 shadow-sm" role="alert">
                            <p class="font-bold text-rose-200">Please fix the following:</p>
                            <ul class="mt-1.5 list-disc space-y-1 pl-4 text-rose-100">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (session('status'))
                        <div class="mb-5 rounded-2xl border border-mint/40 bg-mint/10 px-4 py-3 text-xs font-semibold text-mint" role="status">
                            {{ session('status') }}
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </div>
        </main>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.getAttribute('aria-controls'));

                if (! (input instanceof HTMLInputElement)) {
                    return;
                }

                const showing = input.type === 'password';
                input.type = showing ? 'text' : 'password';
                button.setAttribute('aria-pressed', showing ? 'true' : 'false');
                button.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
                button.querySelector('[data-eye-open]')?.classList.toggle('hidden', showing);
                button.querySelector('[data-eye-shut]')?.classList.toggle('hidden', ! showing);
            });
        });
    </script>
@endpush
