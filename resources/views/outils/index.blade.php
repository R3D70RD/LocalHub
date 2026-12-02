@extends('layouts.app')

@section('title', __('interface.tools'))

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="lh-page-title">{{ __('interface.tools') }}</h1>
            <p class="mt-1 text-sm lh-muted">{{ __('interface.tools_intro') }}</p>
        </div>
        @auth
            <a href="{{ route('outils.create') }}"
               class="lh-btn self-start sm:self-auto">
                + {{ __('interface.new_tool') }}
            </a>
        @endauth
    </div>

    <form method="get" action="{{ route('outils.index') }}"
          class="mb-6 grid gap-3 lh-card sm:grid-cols-[1fr_2fr_auto]">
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
        <div>
            <label for="q" class="mb-1 block text-xs font-semibold text-slate-600">
                {{ __('interface.search') }}
            </label>
            <input id="q" name="q" type="search" value="{{ request('q') }}"
                   placeholder="{{ __('interface.search_placeholder') }}"
                   class="lh-input">
        </div>
        <div class="flex items-end">
            <button type="submit"
                    class="w-full lh-btn">
                {{ __('interface.filter') }}
            </button>
        </div>
    </form>

    <section class="grid gap-4 sm:grid-cols-2">
        @forelse ($outils as $outil)
            <article class="lh-card lh-card-hover lh-fade-up relative">
                @php($image = $outil->medias->first())
                @if ($image)
                    <img src="{{ $image->url() }}" alt="{{ $outil->titre }}"
                         class="mb-4 h-44 w-full rounded-lg object-cover">
                @endif
                <div class="flex items-start justify-between gap-3">
                    <h2 class="lh-section-title">
                        <a href="{{ route('outils.show', $outil) }}" class="lh-stretched-link hover:underline">{{ $outil->titre }}</a>
                    </h2>
                    <span class="lh-chip shrink-0 {{ $outil->disponible ? 'lh-chip-success' : 'lh-chip-danger' }}">
                        {{ $outil->disponible ? __('interface.available') : __('interface.unavailable') }}
                    </span>
                </div>
                <p class="mt-1 text-sm lh-muted">
                    {{ __('interface.tool_owner', ['name' => '']) }}
                    @if ($outil->proprietaire)
                        <a href="{{ route('utilisateurs.show', $outil->proprietaire) }}" class="font-medium text-slate-700 hover:underline">{{ $outil->proprietaire->nomComplet() }}</a>
                    @endif
                </p>
                <p class="mt-2 text-sm text-slate-700">{{ \Illuminate\Support\Str::limit($outil->description, 140) }}</p>
                <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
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
            </article>
        @empty
            <div class="lh-card border-dashed text-center sm:col-span-2">
                <p class="text-sm lh-muted">{{ __('interface.no_tools') }}</p>
            </div>
        @endforelse
    </section>

    @if ($outils->lastPage() > 1)
        <nav class="mt-8 flex items-center justify-between text-sm" aria-label="Pagination">
            <div class="lh-muted">
                {{ __('interface.page_of', ['current' => $outils->currentPage(), 'last' => $outils->lastPage()]) }}
            </div>
            <div class="flex gap-2">
                @if ($outils->onFirstPage())
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&laquo;</span>
                @else
                    <a href="{{ $outils->previousPageUrl() }}"
                       class="lh-btn lh-btn-secondary lh-btn-sm">&laquo;</a>
                @endif
                @if ($outils->hasMorePages())
                    <a href="{{ $outils->nextPageUrl() }}"
                       class="lh-btn lh-btn-secondary lh-btn-sm">&raquo;</a>
                @else
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&raquo;</span>
                @endif
            </div>
        </nav>
    @endif
@endsection
