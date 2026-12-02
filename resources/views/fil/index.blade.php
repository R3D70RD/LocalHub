@extends('layouts.app')

@section('title', __('interface.feed'))

@section('content')
    @php
        $types = [
            'publication' => __('interface.nav_publications'),
            'outil' => __('interface.nav_tools'),
            'demande_aide' => __('interface.help_requests'),
            'annonce' => __('interface.market'),
            'evenement' => __('interface.events'),
            'rencontre' => __('interface.meetups'),
        ];
        $routes = [
            'publication' => 'publications.show',
            'outil' => 'outils.show',
            'demande_aide' => 'demandes-aide.show',
            'annonce' => 'annonces.show',
            'evenement' => 'evenements.show',
            'rencontre' => 'rencontres.show',
        ];
    @endphp

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="lh-page-title">{{ __('interface.feed') }}</h1>
            <p class="mt-1 text-sm lh-muted">{{ __('interface.feed_intro') }}</p>
        </div>
        <span class="lh-chip lh-chip-accent self-start sm:self-auto">{{ __('interface.scope_'.$scope) }}</span>
    </div>

    @if ($estVisiteur)
        <div class="lh-alert lh-alert-info mb-6">
            <p>{{ __('interface.guest_country_only') }}</p>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_280px] lg:items-start">
        <section class="order-2 space-y-4 lg:order-1">
            @auth
                {{-- Composeur rapide : publier sans quitter le fil. --}}
                <div class="lh-card">
                    <form method="post" action="{{ route('publications.store') }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div class="flex items-start gap-3">
                            @include('partials.avatar', ['utilisateur' => auth()->user()])
                            <div class="min-w-0 flex-1 space-y-3">
                                <input id="composer_titre" name="titre" value="{{ old('titre') }}"
                                       placeholder="{{ __('interface.composer_title_placeholder') }}"
                                       aria-label="{{ __('interface.title') }}"
                                       maxlength="120" required class="lh-input">
                                <textarea id="composer_description" name="description" rows="3"
                                          placeholder="{{ __('interface.composer_body_placeholder') }}"
                                          aria-label="{{ __('interface.content') }}"
                                          maxlength="5000" required class="lh-input">{{ old('description') }}</textarea>

                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <select name="portee" aria-label="{{ __('interface.scope_label') }}"
                                                class="lh-input w-auto">
                                            <option value="quartier" @selected(old('portee', 'quartier') === 'quartier')>{{ __('interface.scope_quartier') }}</option>
                                            <option value="ville" @selected(old('portee', 'quartier') === 'ville')>{{ __('interface.scope_ville') }}</option>
                                            <option value="pays" @selected(old('portee', 'quartier') === 'pays')>{{ __('interface.scope_pays') }}</option>
                                        </select>
                                        <label class="lh-btn lh-btn-secondary lh-btn-sm cursor-pointer">
                                            <span aria-hidden="true">🖼️</span>
                                            {{ __('interface.images') }}
                                            <input type="file" name="images[]" multiple
                                                   accept="image/jpeg,image/png,image/webp" class="sr-only">
                                        </label>
                                    </div>
                                    <button type="submit" class="lh-btn">{{ __('interface.publish') }}</button>
                                </div>

                                <p class="text-xs lh-faint">
                                    <a href="{{ route('publications.create') }}" class="lh-link">{{ __('interface.composer_more') }}</a>
                                </p>
                            </div>
                        </div>
                    </form>
                </div>
            @endauth

            @forelse ($fil as $item)
                <article class="lh-card lh-card-hover lh-fade-up relative">
                    <div class="flex items-start gap-3">
                        @include('partials.avatar', ['utilisateur' => $item->auteur])
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h2 class="lh-section-title leading-snug">
                                        <a href="{{ route($routes[$item->type], $item->id) }}" class="lh-stretched-link hover:underline">
                                            {{ $item->titre }}
                                        </a>
                                    </h2>
                                    <p class="mt-1 text-sm lh-muted">
                                        {{ __('interface.by_author', ['name' => '']) }}
                                        @if ($item->auteur)
                                            <a href="{{ route('utilisateurs.show', $item->auteur) }}" class="font-medium text-slate-700 hover:underline">{{ $item->auteur->nomComplet() }}</a>
                                        @endif
                                        · {{ \Illuminate\Support\Carbon::parse($item->date_publication)->diffForHumans() }}
                                    </p>
                                </div>
                                <span class="lh-chip lh-chip-accent">{{ $types[$item->type] }}</span>
                            </div>

                            <p class="mt-3 text-sm leading-relaxed text-slate-700">
                                {{ \Illuminate\Support\Str::limit($item->description, 220) }}
                            </p>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="lh-chip">{{ __('interface.scope_'.$item->portee) }}</span>
                                    @if ($item->categorie)
                                        <span class="lh-chip">{{ $item->categorie->nom }}</span>
                                    @endif
                                </div>
                                <a href="{{ route($routes[$item->type], $item->id) }}" class="lh-link text-xs">
                                    {{ __('interface.details') }} →
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="lh-card border-dashed text-center">
                    <p class="text-sm lh-muted">{{ __('interface.no_feed') }}</p>
                </div>
            @endforelse
        </section>

        <aside class="order-1 lg:order-2 lg:sticky lg:top-20">
            <form method="get" action="{{ route('home') }}" class="lh-card space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider lh-faint">{{ __('interface.filter') }}</h2>

                @unless ($estVisiteur)
                    <div>
                        <label for="scope" class="mb-1 block text-xs font-semibold text-slate-600">
                            {{ __('interface.scope') }}
                        </label>
                        <select id="scope" name="scope" class="lh-input">
                            <option value="quartier" @selected($scope === 'quartier')>{{ __('interface.scope_quartier') }}</option>
                            <option value="ville" @selected($scope === 'ville')>{{ __('interface.scope_ville') }}</option>
                            <option value="pays" @selected($scope === 'pays')>{{ __('interface.scope_pays') }}</option>
                        </select>
                    </div>
                @endunless

                <div>
                    <label for="q" class="mb-1 block text-xs font-semibold text-slate-600">
                        {{ __('interface.search') }}
                    </label>
                    <input id="q" name="q" type="search" value="{{ request('q') }}"
                           placeholder="{{ __('interface.search_placeholder') }}"
                           class="lh-input">
                </div>

                <button type="submit" class="lh-btn w-full">{{ __('interface.filter') }}</button>
            </form>
        </aside>
    </div>

    @if ($fil->lastPage() > 1)
        <nav class="mt-8 flex items-center justify-between text-sm" aria-label="Pagination">
            <div class="lh-muted">{{ __('interface.page_of', ['current' => $fil->currentPage(), 'last' => $fil->lastPage()]) }}</div>
            <div class="flex gap-2">
                @if ($fil->onFirstPage())
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&laquo;</span>
                @else
                    <a href="{{ $fil->previousPageUrl() }}" class="lh-btn lh-btn-secondary lh-btn-sm">&laquo;</a>
                @endif

                @if ($fil->hasMorePages())
                    <a href="{{ $fil->nextPageUrl() }}" class="lh-btn lh-btn-secondary lh-btn-sm">&raquo;</a>
                @else
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&raquo;</span>
                @endif
            </div>
        </nav>
    @endif
@endsection
