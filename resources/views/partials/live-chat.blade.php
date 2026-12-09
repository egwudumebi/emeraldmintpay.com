@php
    $tawkProperty = config('services.tawk.property_id');
    $tawkWidget = config('services.tawk.widget_id') ?: 'default';
    $chatUser = auth()->user();
    $showChat = filled($tawkProperty)
        && ! request()->routeIs('operations*')
        && ! ($chatUser instanceof \App\Models\User && $chatUser->staff);
@endphp

@if ($showChat)
    <script>
        window.Tawk_API = window.Tawk_API || {};
        window.Tawk_LoadStart = new Date();
        @if ($chatUser instanceof \App\Models\User)
            window.Tawk_API.visitor = @json(['name' => $chatUser->name, 'email' => $chatUser->email]);
        @endif
        (function () {
            const script = document.createElement('script');
            script.async = true;
            script.src = @json('https://embed.tawk.to/'.rawurlencode($tawkProperty).'/'.rawurlencode($tawkWidget));
            script.charset = 'UTF-8';
            script.setAttribute('crossorigin', '*');
            document.body.appendChild(script);
        })();
    </script>
@endif
