@extends('layouts.app')

@section('title', 'Emerald Mint — Accounts, transfers & live exchange rates')

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
@endpush

@section('content')
    @include('partials.landing.nav')

    <main>
        @include('partials.landing.hero')
        @include('partials.landing.currencies')
        @include('partials.landing.capabilities')
        @include('partials.landing.rates')
        @include('partials.landing.features')
        @include('partials.landing.trust')
    </main>

    @include('partials.landing.footer')
@endsection

@push('scripts')
    @vite('resources/js/landing.js')
@endpush
