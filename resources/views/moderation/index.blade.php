@extends('layouts.app')

@section('title', __('interface.moderation'))

@section('content')
    <div class="mb-6">
        <h1 class="lh-page-title">{{ __('interface.moderation_queue') }}</h1>
        <p class="mt-1 text-sm lh-muted">{{ __('interface.moderation_intro') }}</p>
    </div>

    <section class="space-y-4">
        @forelse ($signalements as $signalement)
            @php($cible = $signalement->cible())
            <article class="lh-card lh-fade-up">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            #{{ $signalement->id_signalement }} · {{ $signalement->cible_type }} #{{ $signalement->cible_id }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ __('interface.report_by', ['name' => trim(($signalement->utilisateur?->prenom ?? '').' '.($signalement->utilisateur?->nom ?? ''))]) }}
                            · {{ $signalement->created_at?->diffForHumans() }}
                        </p>
                    </div>
                    <span class="lh-chip lh-chip-accent">
                        {{ __('interface.report_reason_'.$signalement->motif) }}
                    </span>
                </div>

                @if ($signalement->description)
                    <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $signalement->description }}</p>
                @endif

                @if ($cible)
                    <p class="mt-2 text-sm text-slate-500">
                        {{ __('interface.report_target') }} :
                        <span class="font-medium text-slate-800">{{ $cible->titre ?? $cible->nom ?? ('#'.$signalement->cible_id) }}</span>
                    </p>
                @endif

                <form method="post" action="{{ route('moderation.traiter', $signalement) }}"
                      class="mt-4 grid gap-3 sm:grid-cols-[auto_1fr_auto]">
                    @csrf
                    <select name="action" class="lh-input">
                        <option value="rejeter">{{ __('interface.moderation_action_rejeter') }}</option>
                        <option value="masquer">{{ __('interface.moderation_action_masquer') }}</option>
                        <option value="avertir">{{ __('interface.moderation_action_avertir') }}</option>
                        <option value="supprimer">{{ __('interface.moderation_action_supprimer') }}</option>
                    </select>
                    <input name="note" placeholder="{{ __('interface.moderation_note') }}"
                           class="lh-input">
                    <button type="submit"
                            class="lh-btn">
                        {{ __('interface.moderate') }}
                    </button>
                </form>
                @error('action') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
            </article>
        @empty
            <div class="lh-card border-dashed text-center">
                <p class="text-sm lh-muted">{{ __('interface.no_reports') }}</p>
            </div>
        @endforelse
    </section>

    @if ($signalements->lastPage() > 1)
        <nav class="mt-8 flex items-center justify-between text-sm" aria-label="Pagination">
            <div class="lh-muted">{{ __('interface.page_of', ['current' => $signalements->currentPage(), 'last' => $signalements->lastPage()]) }}</div>
            <div class="flex gap-2">
                @if ($signalements->onFirstPage())
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&laquo;</span>
                @else
                    <a href="{{ $signalements->previousPageUrl() }}" class="lh-btn lh-btn-secondary lh-btn-sm">&laquo;</a>
                @endif

                @if ($signalements->hasMorePages())
                    <a href="{{ $signalements->nextPageUrl() }}" class="lh-btn lh-btn-secondary lh-btn-sm">&raquo;</a>
                @else
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&raquo;</span>
                @endif
            </div>
        </nav>
    @endif
@endsection
