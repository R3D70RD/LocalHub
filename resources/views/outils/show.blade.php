@extends('layouts.app')

@section('title', $outil->titre)

@section('content')
    <article class="lh-card">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="lh-page-title">{{ $outil->titre }}</h1>
                <p class="mt-1 text-sm lh-muted">
                    {{ __('interface.tool_owner', ['name' => '']) }}
                    @if ($outil->proprietaire)
                        <a href="{{ route('utilisateurs.show', $outil->proprietaire) }}" class="font-medium text-slate-700 hover:underline">{{ $outil->proprietaire->nomComplet() }}</a>
                    @endif
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    <span class="lh-chip {{ $outil->disponible ? 'lh-chip-success' : 'lh-chip-danger' }}">
                        {{ $outil->disponible ? __('interface.available') : __('interface.unavailable') }}
                    </span>
                    <span class="lh-chip">
                        {{ __('interface.condition_'.$outil->etat) }}
                    </span>
                    <span class="lh-chip">
                        {{ __('interface.scope_'.$outil->portee->value) }}
                    </span>
                    @if ($outil->caution)
                        <span class="lh-chip lh-chip-accent">
                            {{ __('interface.tool_deposit') }} : {{ $outil->caution }} $
                        </span>
                    @endif
                </div>
            </div>

            @canany(['update', 'delete'], $outil)
                <div class="flex items-center gap-2">
                    @can('update', $outil)
                        <a href="{{ route('outils.edit', $outil) }}"
                           class="lh-btn lh-btn-secondary lh-btn-sm">
                            {{ __('interface.edit') }}
                        </a>
                    @endcan
                    @can('delete', $outil)
                        <form method="post" action="{{ route('outils.destroy', $outil) }}"
                              onsubmit="return confirm('{{ __('interface.confirm_delete') }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="lh-btn lh-btn-danger lh-btn-sm">
                                {{ __('interface.delete') }}
                            </button>
                        </form>
                    @endcan
                </div>
            @endcanany
        </div>

        @if ($outil->medias->isNotEmpty())
            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                @foreach ($outil->medias as $media)
                    <img src="{{ $media->url() }}" alt="{{ $outil->titre }}"
                         class="max-h-96 w-full rounded-lg object-cover">
                @endforeach
            </div>
        @endif

        <p class="mt-6 whitespace-pre-line text-sm text-slate-700">{{ $outil->description }}</p>
    </article>

    @if ($pretActif)
        <section class="mt-6 lh-alert lh-alert-info">
            <p class="font-medium">{{ __('interface.tool_reserved') }}</p>
            <p class="mt-1">
                {{ __('interface.statut_'.$pretActif->statut->value) }}
                · {{ $pretActif->date_debut->toDateString() }} → {{ $pretActif->date_fin->toDateString() }}
            </p>
            @if (auth()->check() && in_array(auth()->id(), [$pretActif->id_emprunteur, $pretActif->id_proprietaire], true))
                <a href="{{ route('prets.show', $pretActif) }}" class="lh-link mt-2 inline-block">
                    {{ __('interface.my_loans') }} →
                </a>
            @endif
        </section>
    @elseif (auth()->check() && auth()->id() !== $outil->id_proprietaire && $outil->disponible && $outil->statut === 'actif')
        <section class="mt-6 lh-card">
            <h2 class="lh-section-title">{{ __('interface.borrow_request') }}</h2>

            <form method="post" action="{{ route('outils.prets.store', $outil) }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <label for="date_debut" class="block text-sm font-medium text-slate-700">{{ __('interface.loan_start') }}</label>
                    <input id="date_debut" name="date_debut" type="date" required
                           value="{{ old('date_debut', now()->toDateString()) }}"
                           class="mt-1 lh-input">
                    @error('date_debut') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="date_fin" class="block text-sm font-medium text-slate-700">{{ __('interface.loan_end') }}</label>
                    <input id="date_fin" name="date_fin" type="date" required
                           value="{{ old('date_fin', now()->addDays(3)->toDateString()) }}"
                           class="mt-1 lh-input">
                    @error('date_fin') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="message" class="block text-sm font-medium text-slate-700">{{ __('interface.loan_message') }}</label>
                    <textarea id="message" name="message" rows="3"
                              class="mt-1 lh-input">{{ old('message') }}</textarea>
                    @error('message') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    @error('pret') <p class="mb-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                    <button type="submit"
                            class="lh-btn">
                        {{ __('interface.borrow') }}
                    </button>
                </div>
            </form>
        </section>
    @elseif (! auth()->check())
        <p class="mt-6 lh-card text-sm text-slate-600">
            <a href="{{ route('login') }}" class="lh-link">{{ __('interface.nav_login') }}</a>
            {{ __('interface.borrow_request') }}
        </p>
    @endif

    <div class="mt-6 flex items-center gap-4 text-sm">
        <a href="{{ route('outils.index') }}" class="lh-link">
            &larr; {{ __('interface.back') }}
        </a>
        @auth
            <a href="{{ route('prets.index') }}" class="lh-link">
                {{ __('interface.my_loans') }}
            </a>
        @endauth
    </div>
@endsection
