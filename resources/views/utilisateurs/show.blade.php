@extends('layouts.app')

@section('title', $utilisateur->nomComplet())

@section('content')
    <section class="lh-card">
        <div class="flex flex-wrap items-start gap-4">
            @include('partials.avatar', ['utilisateur' => $utilisateur, 'classe' => 'h-16 w-16 text-lg'])

            <div class="min-w-0 flex-1">
                <h1 class="lh-page-title">{{ $utilisateur->nomComplet() }}</h1>

                @if ($utilisateur->ville)
                    <p class="mt-1 text-sm lh-muted">
                        📍 {{ $utilisateur->quartier?->nom_fr ?? $utilisateur->ville->nom_fr }}
                        @if ($utilisateur->quartier?->ville && $utilisateur->quartier?->ville?->id_ville !== $utilisateur->ville?->id_ville)
                            · {{ $utilisateur->ville->nom_fr }}
                        @endif
                    </p>
                @endif

                @if ($utilisateur->bio)
                    <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $utilisateur->bio }}</p>
                @endif

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @auth
                        @if ((int) auth()->id() !== (int) $utilisateur->id_utilisateur)
                            <form method="post" action="{{ route('conversations.demarrer') }}">
                                @csrf
                                <input type="hidden" name="destinataire" value="{{ $utilisateur->id_utilisateur }}">
                                <button type="submit" class="lh-btn lh-btn-sm">
                                    {{ __('interface.nav_messages') }}
                                </button>
                            </form>
                        @else
                            <a href="{{ route('account.show') }}" class="lh-btn lh-btn-secondary lh-btn-sm">
                                {{ __('interface.nav_account') }}
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="lh-btn lh-btn-sm">
                            {{ __('interface.nav_login') }}
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    <section class="mt-6">
        <h2 class="lh-section-title">{{ __('interface.publications') }}</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @forelse ($publications as $publication)
                <article class="lh-card lh-card-hover lh-fade-up relative">
                    <h3 class="font-semibold text-slate-900">
                        <a href="{{ route('publications.show', $publication) }}" class="lh-stretched-link hover:underline">
                            {{ $publication->titre }}
                        </a>
                    </h3>
                    <p class="mt-1 line-clamp-3 text-sm lh-muted">{{ $publication->description }}</p>
                    <p class="mt-3 text-xs lh-faint">
                        {{ $publication->date_creation?->diffForHumans() }}
                    </p>
                </article>
            @empty
                <p class="text-sm lh-muted">{{ __('interface.no_publications') }}</p>
            @endforelse
        </div>

        @if ($publications->lastPage() > 1)
            <nav class="mt-6 flex items-center justify-between text-sm" aria-label="Pagination">
                <div class="lh-muted">{{ __('interface.page_of', ['current' => $publications->currentPage(), 'last' => $publications->lastPage()]) }}</div>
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
    </section>
@endsection
