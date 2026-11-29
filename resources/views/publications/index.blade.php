@extends('layouts.app')

@section('title', __('interface.publications'))

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="lh-page-title">{{ __('interface.publications') }}</h1>
            <p class="mt-1 text-sm lh-muted">
                {{ $estVisiteur ? __('interface.publications_intro_guest') : __('interface.publications_intro') }}
            </p>
        </div>
        @auth
            <a href="{{ route('publications.create') }}" class="lh-btn self-start sm:self-auto">
                + {{ __('interface.new_publication') }}
            </a>
        @endauth
    </div>

    @if ($estVisiteur)
        <div class="lh-alert lh-alert-info mb-6">
            <p>{{ __('interface.guest_country_only') }}</p>
            <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1">
                <a href="{{ route('login') }}" class="lh-link underline underline-offset-4">
                    {{ __('interface.nav_login') }}
                </a>
                <a href="{{ route('register') }}" class="lh-link underline underline-offset-4">
                    {{ __('interface.nav_register') }}
                </a>
            </p>
        </div>
    @endif

    <form method="get" action="{{ route('publications.index') }}"
          class="lh-card mb-6 grid gap-3 {{ $estVisiteur ? 'sm:grid-cols-[2fr_auto]' : 'sm:grid-cols-[1fr_2fr_auto]' }}">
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

        <div class="flex items-end">
            <button type="submit" class="lh-btn w-full">
                {{ __('interface.filter') }}
            </button>
        </div>
    </form>

    <section class="space-y-4">
        @forelse ($publications as $publication)
            <article class="lh-card lh-card-hover lh-fade-up relative">
                <div class="flex items-start gap-3">
                    @include('partials.avatar', ['utilisateur' => $publication->utilisateur])
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="lh-section-title leading-snug">
                                    <a href="{{ route('publications.show', $publication) }}" class="lh-stretched-link hover:underline">
                                        {{ $publication->titre }}
                                    </a>
                                </h2>
                                <p class="mt-1 text-sm lh-muted">
                                    {{ __('interface.by_author', ['name' => '']) }}
                                    @if ($publication->utilisateur)
                                        <a href="{{ route('utilisateurs.show', $publication->utilisateur) }}" class="font-medium text-slate-700 hover:underline">{{ $publication->utilisateur->nomComplet() }}</a>
                                    @endif
                                    @if ($publication->date_creation)
                                        · {{ $publication->date_creation->diffForHumans() }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="lh-chip">{{ __('interface.scope_'.$publication->portee->value) }}</span>
                                @if ($publication->category)
                                    <span class="lh-chip lh-chip-accent">{{ $publication->category->nom }}</span>
                                @endif
                            </div>
                        </div>

                        @php($premiereImage = $publication->medias->first())
                        @if ($premiereImage)
                            <img src="{{ $premiereImage->url() }}" alt="{{ $publication->titre }}"
                                 class="mt-4 max-h-72 w-full rounded-lg object-cover">
                        @endif

                        <p class="mt-3 text-sm leading-relaxed text-slate-700">
                            {{ \Illuminate\Support\Str::limit($publication->description, 240) }}
                        </p>

                        @include('publications._traduction')

                        <div class="mt-4 flex items-center gap-4 border-t border-slate-100 pt-3 text-xs lh-muted">
                            <span>👍 {{ $publication->reactions_count }}</span>
                            <span>💬 {{ $publication->commentaires_count }}</span>
                            <a href="{{ route('publications.show', $publication) }}" class="lh-link ml-auto">
                                {{ __('interface.comments') }} →
                            </a>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="lh-card border-dashed text-center">
                <p class="text-sm lh-muted">{{ __('interface.no_publications') }}</p>
            </div>
        @endforelse
    </section>

    @if ($publications->lastPage() > 1)
        <nav class="mt-8 flex items-center justify-between text-sm" aria-label="Pagination">
            <div class="lh-muted">
                {{ __('interface.page_of', ['current' => $publications->currentPage(), 'last' => $publications->lastPage()]) }}
            </div>
            <div class="flex gap-2">
                @if ($publications->onFirstPage())
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&laquo;</span>
                @else
                    <a href="{{ $publications->previousPageUrl() }}" class="lh-btn lh-btn-secondary lh-btn-sm">&laquo;</a>
                @endif

                @if ($publications->hasMorePages())
                    <a href="{{ $publications->nextPageUrl() }}" class="lh-btn lh-btn-secondary lh-btn-sm">&raquo;</a>
                @else
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&raquo;</span>
                @endif
            </div>
        </nav>
    @endif
@endsection
