@extends('layouts.app')

@section('title', 'Emerald Mint Bank — Institutional USD & Sovereign Crypto')

@section('content')
    @include('partials.landing.nav')

    <main>
        @include('partials.landing.hero')
        @include('partials.landing.partners')
        @include('partials.landing.features')
        @include('partials.landing.crypto-matrix')
        @include('partials.landing.trust')
    </main>

    @include('partials.landing.footer')
@endsection
