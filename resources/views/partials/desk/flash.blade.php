@if (session('status'))
    <div class="mb-5 flex items-center justify-between gap-3 rounded-2xl border border-desk-teal/30 bg-desk-teal/10 px-4 py-3 text-sm font-medium text-desk-teal" data-dismissible>
        <p>{{ session('status') }}</p>
        <button type="button" data-dismiss class="inline-flex size-7 shrink-0 items-center justify-center rounded-full text-desk-teal/70 transition hover:bg-desk-teal/15 hover:text-desk-teal" aria-label="Dismiss notification">
            @include('partials.desk.icon', ['name' => 'close'])
        </button>
    </div>
@endif
@if ($errors->any())
    <div class="mb-5 flex items-center justify-between gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600" data-dismissible>
        <p>{{ $errors->first() }}</p>
        <button type="button" data-dismiss class="inline-flex size-7 shrink-0 items-center justify-center rounded-full text-red-500 transition hover:bg-red-100 hover:text-red-700" aria-label="Dismiss notification">
            @include('partials.desk.icon', ['name' => 'close'])
        </button>
    </div>
@endif
