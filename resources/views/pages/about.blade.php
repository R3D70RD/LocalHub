@extends('layouts.app')

@section('title', __('interface.about'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <header class="lh-card">
            <span class="lh-brand-mark" aria-hidden="true">LH</span>
            <h1 class="lh-page-title mt-4">{{ __('interface.about_title') }}</h1>
            <p class="mt-3 text-slate-700">{{ __('interface.about_intro') }}</p>
        </header>

        <section class="lh-card mt-6">
            <h2 class="lh-section-title">{{ __('interface.about_mission_title') }}</h2>
            <p class="mt-3 text-sm text-slate-700">{{ __('interface.about_mission') }}</p>
        </section>

        <section class="lh-card mt-6">
            <h2 class="lh-section-title">{{ __('interface.about_features_title') }}</h2>
            <ul class="mt-3 space-y-2 text-sm text-slate-700">
                <li>📰 {{ __('interface.about_feature_feed') }}</li>
                <li>🛠️ {{ __('interface.about_feature_tools') }}</li>
                <li>🤝 {{ __('interface.about_feature_help') }}</li>
                <li>🛒 {{ __('interface.about_feature_market') }}</li>
                <li>📅 {{ __('interface.about_feature_events') }}</li>
                <li>🫂 {{ __('interface.about_feature_meetups') }}</li>
            </ul>
        </section>

        <section class="lh-card mt-6">
            <h2 class="lh-section-title">{{ __('interface.about_values_title') }}</h2>
            <p class="mt-3 text-sm text-slate-700">{{ __('interface.about_values') }}</p>
        </section>

        <div class="mt-6 flex flex-wrap gap-2">
            <a href="{{ url('/') }}" class="lh-btn">{{ __('interface.nav_publications') }}</a>
            @guest
                <a href="{{ route('register') }}" class="lh-btn lh-btn-secondary">{{ __('interface.nav_register') }}</a>
            @endguest
        </div>
    </div>
@endsection
