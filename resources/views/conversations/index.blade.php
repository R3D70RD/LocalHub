@extends('layouts.app')

@section('title', __('interface.conversations'))

@section('content')
    <div class="mb-6">
        <h1 class="lh-page-title">{{ __('interface.conversations') }}</h1>
        <p class="mt-1 text-sm lh-muted">{{ __('interface.conversations_intro') }}</p>
    </div>

    <form method="post" action="{{ route('conversations.demarrer') }}"
          class="lh-card mb-6 flex flex-col gap-3 sm:flex-row sm:items-end">
        @csrf
        <div class="flex-1">
            <label for="destinataire" class="mb-1 block text-xs font-semibold text-slate-600">
                {{ __('interface.choose_recipient') }}
            </label>
            <select id="destinataire" name="destinataire" class="lh-input">
                @foreach ($destinataires as $destinataire)
                    <option value="{{ $destinataire->id_utilisateur }}">{{ $destinataire->prenom }} {{ $destinataire->nom }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="lh-btn">
            {{ __('interface.start_conversation') }}
        </button>
    </form>
    @error('destinataire') <p class="mb-4 text-sm text-rose-600">{{ $message }}</p> @enderror

    <section class="space-y-3">
        @forelse ($conversations as $conversation)
            @php($autre = $conversation->membres->first(fn ($membre) => (int) $membre->id_utilisateur !== (int) auth()->id()))
            @php($dernier = $conversation->messages->last())
            @php($nombreNonLus = $nonLus[$conversation->id_conversation] ?? 0)
            <a href="{{ route('conversations.show', $conversation) }}"
               class="lh-card lh-card-hover lh-fade-up block">
                <div class="flex items-start gap-3">
                    <span class="lh-avatar" aria-hidden="true">
                        {{ mb_substr($autre?->utilisateur?->prenom ?? $autre?->utilisateur?->nom ?? '?', 0, 1) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-semibold text-slate-900">
                                {{ trim(($autre?->utilisateur?->prenom ?? '').' '.($autre?->utilisateur?->nom ?? '')) }}
                            </p>
                            @if ($nombreNonLus > 0)
                                <span class="lh-chip lh-chip-danger font-semibold">
                                    {{ $nombreNonLus }}
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm lh-muted">
                            {{ $dernier?->contenu ? \Illuminate\Support\Str::limit($dernier->contenu, 120) : __('interface.no_messages') }}
                        </p>
                    </div>
                </div>
            </a>
        @empty
            <div class="lh-card border-dashed text-center">
                <p class="text-sm lh-muted">{{ __('interface.no_conversations') }}</p>
            </div>
        @endforelse
    </section>
@endsection
