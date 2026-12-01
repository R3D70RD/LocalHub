@extends('layouts.app')

@section('title', $rencontre->titre)

@section('content')
    <article class="lh-card lh-fade-up">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="lh-page-title">{{ $rencontre->titre }}</h1>
                <p class="mt-1 text-sm lh-muted">
                    {{ __('interface.by_author', ['name' => '']) }}
                    @if ($rencontre->utilisateur)
                        <a href="{{ route('utilisateurs.show', $rencontre->utilisateur) }}" class="font-medium text-slate-700 hover:underline">{{ $rencontre->utilisateur->nomComplet() }}</a>
                    @endif
                    · {{ $rencontre->created_at?->diffForHumans() }}
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    <span class="lh-chip">{{ __('interface.scope_'.$rencontre->portee->value) }}</span>
                    @if ($rencontre->categorie)
                        <span class="lh-chip lh-chip-accent">{{ $rencontre->categorie->nom }}</span>
                    @endif
                    @if ($rencontre->date_heure)
                        <span class="lh-chip lh-chip-accent">{{ $rencontre->date_heure->format('Y-m-d H:i') }}</span>
                    @endif
                    @if ($rencontre->lieu)
                        <span class="lh-chip">{{ $rencontre->lieu }}</span>
                    @endif
                </div>
            </div>

            @canany(['update', 'delete'], $rencontre)
                <div class="flex items-center gap-2">
                    @can('update', $rencontre)
                        <a href="{{ route('rencontres.edit', $rencontre) }}" class="lh-btn lh-btn-secondary lh-btn-sm">{{ __('interface.edit') }}</a>
                    @endcan
                    @can('delete', $rencontre)
                        <form method="post" action="{{ route('rencontres.destroy', $rencontre) }}" onsubmit="return confirm('{{ __('interface.confirm_delete') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="lh-btn lh-btn-danger lh-btn-sm">{{ __('interface.delete') }}</button>
                        </form>
                    @endcan
                </div>
            @endcanany
        </div>

        <p class="mt-6 whitespace-pre-line text-sm text-slate-700">{{ $rencontre->description }}</p>

        @if ($rencontre->interets)
            <div class="mt-4 flex flex-wrap gap-2 text-xs">
                @foreach ($rencontre->interets as $interet)
                    <span class="lh-chip lh-chip-accent">{{ $interet }}</span>
                @endforeach
            </div>
        @endif

        <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4 text-sm text-slate-600">
            <span>{{ __('interface.members') }} : {{ $inscrits }}</span>
            @if ($placesRestantes !== null)
                <span>· {{ __('interface.spots_left') }} : {{ $placesRestantes }}</span>
            @endif
        </div>
    </article>

    @auth
        <section class="mt-6 lh-card">
            @if ($membre)
                <p class="text-sm text-emerald-700">{{ __('interface.meetup_joined') }}</p>
                <form method="post" action="{{ route('rencontres.membres.destroy', $rencontre) }}" class="mt-3">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="lh-btn lh-btn-secondary">{{ __('interface.leave') }}</button>
                </form>
            @else
                <form method="post" action="{{ route('rencontres.membres.store', $rencontre) }}">
                    @csrf
                    <button type="submit" class="lh-btn">{{ __('interface.join') }}</button>
                </form>
            @endif
        </section>
    @endauth

    <div class="mt-6">
        <a href="{{ route('rencontres.index') }}" class="lh-link text-sm">&larr; {{ __('interface.back') }}</a>
    </div>
@endsection
