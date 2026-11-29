@extends('layouts.app')

@section('title', $demande->titre)

@section('content')
    <article class="lh-card lh-fade-up">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="lh-page-title">{{ $demande->titre }}</h1>
                <p class="mt-1 text-sm lh-muted">
                    {{ __('interface.by_author', ['name' => '']) }}
                    @if ($demande->utilisateur)
                        <a href="{{ route('utilisateurs.show', $demande->utilisateur) }}" class="font-medium text-slate-700 hover:underline">{{ $demande->utilisateur->nomComplet() }}</a>
                    @endif
                    · {{ $demande->created_at?->diffForHumans() }}
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    <span class="lh-chip">{{ __('interface.scope_'.$demande->portee->value) }}</span>
                    @if ($demande->categorie)
                        <span class="lh-chip lh-chip-accent">{{ $demande->categorie->nom }}</span>
                    @endif
                    @if ($demande->urgent)
                        <span class="lh-chip lh-chip-danger">{{ __('interface.urgent') }}</span>
                    @endif
                    @if ($demande->date_limite)
                        <span class="lh-chip lh-chip-accent">{{ __('interface.deadline') }} : {{ $demande->date_limite->toDateString() }}</span>
                    @endif
                </div>
            </div>

            @canany(['update', 'delete'], $demande)
                <div class="flex items-center gap-2">
                    @can('update', $demande)
                        <a href="{{ route('demandes-aide.edit', $demande) }}" class="lh-btn lh-btn-secondary lh-btn-sm">{{ __('interface.edit') }}</a>
                    @endcan
                    @can('delete', $demande)
                        <form method="post" action="{{ route('demandes-aide.destroy', $demande) }}" onsubmit="return confirm('{{ __('interface.confirm_delete') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="lh-btn lh-btn-danger lh-btn-sm">{{ __('interface.delete') }}</button>
                        </form>
                    @endcan
                </div>
            @endcanany
        </div>

        <p class="mt-6 whitespace-pre-line text-sm text-slate-700">{{ $demande->description }}</p>
    </article>

    <section class="mt-8 lh-card">
        <h2 class="lh-section-title">{{ __('interface.offers') }} ({{ $demande->offres->count() }})</h2>

        <div class="mt-4 space-y-3">
            @forelse ($demande->offres as $offre)
                <div class="lh-subtle flex gap-3 p-3">
                    @include('partials.avatar', ['utilisateur' => $offre->utilisateur])
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-slate-800">
                            @if ($offre->utilisateur)
                                <a href="{{ route('utilisateurs.show', $offre->utilisateur) }}" class="hover:underline">{{ $offre->utilisateur->nomComplet() }}</a>
                            @endif
                            <span class="ml-2 text-xs font-normal lh-faint">{{ $offre->created_at?->diffForHumans() }}</span>
                        </p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $offre->description }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('interface.no_offers') }}</p>
            @endforelse
        </div>

        @auth
            @if (! $dejaOffert && (int) auth()->id() !== (int) $demande->id_utilisateur)
                <form method="post" action="{{ route('demandes-aide.offres.store', $demande) }}" class="mt-5 space-y-3">
                    @csrf
                    <textarea name="description" rows="3" required maxlength="2000"
                              placeholder="{{ __('interface.help_offer_placeholder') }}"
                              class="lh-input">{{ old('description') }}</textarea>
                    @error('description') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                    <button type="submit" class="lh-btn">{{ __('interface.send_help_offer') }}</button>
                </form>
            @endif
        @endauth
    </section>

    <div class="mt-6">
        <a href="{{ route('demandes-aide.index') }}" class="lh-link text-sm">&larr; {{ __('interface.back') }}</a>
    </div>
@endsection
