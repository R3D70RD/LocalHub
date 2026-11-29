@extends('layouts.app')

@section('title', $annonce->titre)

@section('content')
    <article class="lh-card lh-fade-up">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="lh-page-title">{{ $annonce->titre }}</h1>
                <p class="mt-1 text-sm lh-muted">
                    {{ __('interface.by_author', ['name' => '']) }}
                    @if ($annonce->utilisateur)
                        <a href="{{ route('utilisateurs.show', $annonce->utilisateur) }}" class="font-medium text-slate-700 hover:underline">{{ $annonce->utilisateur->nomComplet() }}</a>
                    @endif
                    · {{ $annonce->created_at?->diffForHumans() }}
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    <span class="lh-chip">{{ __('interface.scope_'.$annonce->portee->value) }}</span>
                    @if ($annonce->categorie)
                        <span class="lh-chip lh-chip-accent">{{ $annonce->categorie->nom }}</span>
                    @endif
                    <span class="lh-chip">{{ __('interface.type_'.$annonce->type_annonce) }}</span>
                    @if ($annonce->estGratuite())
                        <span class="lh-chip lh-chip-success">{{ __('interface.free') }}</span>
                    @elseif ($annonce->prix !== null)
                        <span class="lh-chip lh-chip-accent">{{ $annonce->prix }} $</span>
                    @endif
                </div>
            </div>

            @canany(['update', 'delete'], $annonce)
                <div class="flex items-center gap-2">
                    @can('update', $annonce)
                        <a href="{{ route('annonces.edit', $annonce) }}" class="lh-btn lh-btn-secondary lh-btn-sm">{{ __('interface.edit') }}</a>
                    @endcan
                    @can('delete', $annonce)
                        <form method="post" action="{{ route('annonces.destroy', $annonce) }}" onsubmit="return confirm('{{ __('interface.confirm_delete') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="lh-btn lh-btn-danger lh-btn-sm">{{ __('interface.delete') }}</button>
                        </form>
                    @endcan
                </div>
            @endcanany
        </div>

        <p class="mt-6 whitespace-pre-line text-sm text-slate-700">{{ $annonce->description }}</p>
    </article>

    @auth
        @if ((int) auth()->id() !== (int) $annonce->id_utilisateur)
            <section class="mt-6 lh-card">
                <h2 class="lh-section-title">{{ __('interface.make_offer') }}</h2>
                <form method="post" action="{{ route('annonces.offres.store', $annonce) }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="montant" class="block text-sm font-medium text-slate-700">{{ __('interface.offer_amount') }}</label>
                        <input id="montant" name="montant" type="number" step="0.01" min="0" value="{{ old('montant') }}"
                               class="mt-1 lh-input">
                        @error('montant') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="message" class="block text-sm font-medium text-slate-700">{{ __('interface.offer_message') }}</label>
                        <textarea id="message" name="message" rows="3" class="mt-1 lh-input">{{ old('message') }}</textarea>
                        @error('message') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="lh-btn">{{ __('interface.send_offer') }}</button>
                </form>
            </section>
        @else
            <section class="mt-6 lh-card">
                <h2 class="lh-section-title">{{ __('interface.offers') }} ({{ $annonce->offres->count() }})</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($annonce->offres as $offre)
                        <div class="lh-subtle flex gap-3 p-3">
                            @include('partials.avatar', ['utilisateur' => $offre->utilisateur])
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-slate-800">
                                    @if ($offre->utilisateur)
                                        <a href="{{ route('utilisateurs.show', $offre->utilisateur) }}" class="hover:underline">{{ $offre->utilisateur->nomComplet() }}</a>
                                    @endif
                                    @if ($offre->montant !== null) · {{ $offre->montant }} $ @endif
                                </p>
                                @if ($offre->message)
                                    <p class="mt-1 text-sm text-slate-700">{{ $offre->message }}</p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('interface.no_offers') }}</p>
                    @endforelse
                </div>
            </section>
        @endif
    @endauth

    <section class="mt-6 lh-card">
        <h2 class="lh-section-title">{{ __('interface.chat') }} ({{ $annonce->messages->count() }})</h2>

        <div class="mt-4 space-y-3">
            @forelse ($annonce->messages as $message)
                <div class="lh-subtle flex gap-3 p-3">
                    @include('partials.avatar', ['utilisateur' => $message->expediteur])
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-slate-800">
                            @if ($message->expediteur)
                                <a href="{{ route('utilisateurs.show', $message->expediteur) }}" class="hover:underline">{{ $message->expediteur->nomComplet() }}</a>
                            @endif
                            <span class="ml-2 text-xs font-normal lh-faint">{{ $message->created_at?->diffForHumans() }}</span>
                        </p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $message->contenu }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('interface.no_messages') }}</p>
            @endforelse
        </div>

        @auth
            <form method="post" action="{{ route('annonces.messages.store', $annonce) }}" class="mt-5 space-y-3">
                @csrf
                <textarea name="contenu" rows="3" required maxlength="2000"
                          placeholder="{{ __('interface.message_placeholder') }}"
                          class="lh-input">{{ old('contenu') }}</textarea>
                @error('contenu') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                <button type="submit" class="lh-btn">{{ __('interface.send_message') }}</button>
            </form>
        @endauth
    </section>

    <div class="mt-6">
        <a href="{{ route('annonces.index') }}" class="lh-link text-sm">&larr; {{ __('interface.back') }}</a>
    </div>
@endsection
