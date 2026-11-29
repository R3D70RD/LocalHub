@extends('layouts.app')

@section('title', $titre)

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="lh-page-title">{{ $titre }}</h1>
            <p class="mt-1 text-sm lh-muted">{{ $intro }}</p>
        </div>
        @auth
            <a href="{{ route($routePrefix.'.create') }}" class="lh-btn self-start sm:self-auto">
                + {{ $config['nouveau'] }}
            </a>
        @endauth
    </div>

    <form method="get" action="{{ route($routePrefix.'.index') }}"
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
        @forelse ($entites as $entite)
            <article class="lh-card lh-card-hover lh-fade-up relative">
                <div class="flex items-start gap-3">
                    @include('partials.avatar', ['utilisateur' => $entite->utilisateur])
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="lh-section-title leading-snug">
                                    <a href="{{ route($routePrefix.'.show', $entite) }}" class="lh-stretched-link hover:underline">
                                        {{ $entite->titre }}
                                    </a>
                                </h2>
                                <p class="mt-1 text-sm lh-muted">
                                    {{ __('interface.by_author', ['name' => '']) }}
                                    @if ($entite->utilisateur)
                                        <a href="{{ route('utilisateurs.show', $entite->utilisateur) }}" class="font-medium text-slate-700 hover:underline">{{ $entite->utilisateur->nomComplet() }}</a>
                                    @endif
                                    · {{ $entite->created_at?->diffForHumans() }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="lh-chip">{{ __('interface.scope_'.$entite->portee->value) }}</span>
                                @if ($entite->categorie)
                                    <span class="lh-chip lh-chip-accent">{{ $entite->categorie->nom }}</span>
                                @endif
                                @foreach (($config['badges'])($entite) as $badge)
                                    <span class="lh-chip lh-chip-accent">{{ $badge }}</span>
                                @endforeach
                            </div>
                        </div>

                        <p class="mt-3 text-sm leading-relaxed text-slate-700">
                            {{ \Illuminate\Support\Str::limit($entite->description, 240) }}
                        </p>

                        <div class="mt-3 border-t border-slate-100 pt-3 text-right">
                            <a href="{{ route($routePrefix.'.show', $entite) }}" class="lh-link text-xs">
                                {{ __('interface.details') }} →
                            </a>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="lh-card border-dashed text-center">
                <p class="text-sm lh-muted">{{ $config['vide'] }}</p>
            </div>
        @endforelse
    </section>

    @if ($entites->lastPage() > 1)
        <nav class="mt-8 flex items-center justify-between text-sm" aria-label="Pagination">
            <div class="lh-muted">
                {{ __('interface.page_of', ['current' => $entites->currentPage(), 'last' => $entites->lastPage()]) }}
            </div>
            <div class="flex gap-2">
                @if ($entites->onFirstPage())
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&laquo;</span>
                @else
                    <a href="{{ $entites->previousPageUrl() }}" class="lh-btn lh-btn-secondary lh-btn-sm">&laquo;</a>
                @endif

                @if ($entites->hasMorePages())
                    <a href="{{ $entites->nextPageUrl() }}" class="lh-btn lh-btn-secondary lh-btn-sm">&raquo;</a>
                @else
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&raquo;</span>
                @endif
            </div>
        </nav>
    @endif
@endsection
