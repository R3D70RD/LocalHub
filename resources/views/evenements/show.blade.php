@extends('layouts.app')

@section('title', $evenement->titre)

@section('content')
    <article class="lh-card lh-fade-up">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="lh-page-title">{{ $evenement->titre }}</h1>
                <p class="mt-1 text-sm lh-muted">
                    {{ __('interface.by_author', ['name' => '']) }}
                    @if ($evenement->utilisateur)
                        <a href="{{ route('utilisateurs.show', $evenement->utilisateur) }}" class="font-medium text-slate-700 hover:underline">{{ $evenement->utilisateur->nomComplet() }}</a>
                    @endif
                    · {{ $evenement->created_at?->diffForHumans() }}
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    <span class="lh-chip">{{ __('interface.scope_'.$evenement->portee->value) }}</span>
                    @if ($evenement->categorie)
                        <span class="lh-chip lh-chip-accent">{{ $evenement->categorie->nom }}</span>
                    @endif
                    <span class="lh-chip lh-chip-accent">
                        {{ $evenement->date_debut?->copy()->setTimezone($evenement->timezone_id)->format('Y-m-d H:i') }}
                        @if ($evenement->date_fin)
                            → {{ $evenement->date_fin?->copy()->setTimezone($evenement->timezone_id)->format('Y-m-d H:i') }}
                        @endif
                        ({{ $evenement->timezone_id }})
                    </span>
                    @if ($evenement->lieu)
                        <span class="lh-chip">{{ $evenement->lieu }}</span>
                    @endif
                </div>
            </div>

            @canany(['update', 'delete'], $evenement)
                <div class="flex items-center gap-2">
                    @can('update', $evenement)
                        <a href="{{ route('evenements.edit', $evenement) }}" class="lh-btn lh-btn-secondary lh-btn-sm">{{ __('interface.edit') }}</a>
                    @endcan
                    @can('delete', $evenement)
                        <form method="post" action="{{ route('evenements.destroy', $evenement) }}" onsubmit="return confirm('{{ __('interface.confirm_delete') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="lh-btn lh-btn-danger lh-btn-sm">{{ __('interface.delete') }}</button>
                        </form>
                    @endcan
                </div>
            @endcanany
        </div>

        <p class="mt-6 whitespace-pre-line text-sm text-slate-700">{{ $evenement->description }}</p>

        <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4 text-sm text-slate-600">
            <span>{{ __('interface.registrations') }} : {{ $inscrits }}</span>
            @if ($placesRestantes !== null)
                <span>· {{ __('interface.spots_left') }} : {{ $placesRestantes }}</span>
            @endif
        </div>
    </article>

    @auth
        <section class="mt-6 lh-card">
            @if ($inscrit)
                <p class="text-sm text-emerald-700">{{ __('interface.registered') }}</p>
                <form method="post" action="{{ route('evenements.inscriptions.destroy', $evenement) }}" class="mt-3">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="lh-btn lh-btn-secondary">{{ __('interface.unregister') }}</button>
                </form>
            @else
                <form method="post" action="{{ route('evenements.inscriptions.store', $evenement) }}">
                    @csrf
                    <button type="submit" class="lh-btn">{{ __('interface.register') }}</button>
                </form>
            @endif
        </section>
    @endauth

    <div class="mt-6">
        <a href="{{ route('evenements.index') }}" class="lh-link text-sm">&larr; {{ __('interface.back') }}</a>
    </div>
@endsection
