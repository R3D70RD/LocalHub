@extends('layouts.app')

@section('title', __('interface.my_loans'))

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="lh-page-title">{{ __('interface.my_loans') }}</h1>
            <p class="mt-1 text-sm lh-muted">{{ __('interface.tools_intro') }}</p>
        </div>
        <a href="{{ route('outils.index') }}" class="lh-btn lh-btn-secondary self-start sm:self-auto">
            {{ __('interface.tools') }} →
        </a>
    </div>

    <section class="space-y-4">
        @forelse ($prets as $pret)
            <article class="lh-card lh-card-hover lh-fade-up">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="lh-section-title">
                            <a href="{{ route('prets.show', $pret) }}" class="hover:underline">
                                {{ $pret->outil?->titre }}
                            </a>
                        </h2>
                        <p class="mt-1 text-sm lh-muted">
                            {{ __('interface.loan_borrower') }} :
                            @if ($pret->emprunteur)
                                <a href="{{ route('utilisateurs.show', $pret->emprunteur) }}" class="font-medium text-slate-700 hover:underline">{{ $pret->emprunteur->nomComplet() }}</a>
                            @endif
                            · {{ __('interface.loan_owner') }} :
                            @if ($pret->proprietaire)
                                <a href="{{ route('utilisateurs.show', $pret->proprietaire) }}" class="font-medium text-slate-700 hover:underline">{{ $pret->proprietaire->nomComplet() }}</a>
                            @endif
                        </p>
                    </div>
                    <span class="lh-chip shrink-0">{{ __('interface.statut_'.$pret->statut->value) }}</span>
                </div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-sm lh-muted">
                    <span>{{ __('interface.loan_period') }} : {{ $pret->date_debut?->toDateString() }} → {{ $pret->date_fin?->toDateString() }}</span>
                    <a href="{{ route('prets.show', $pret) }}" class="lh-link text-xs">{{ __('interface.details') }} →</a>
                </div>
            </article>
        @empty
            <div class="lh-card border-dashed text-center">
                <p class="text-sm lh-muted">{{ __('interface.no_loans') }}</p>
            </div>
        @endforelse
    </section>

    @if ($prets->lastPage() > 1)
        <nav class="mt-8 flex items-center justify-between text-sm" aria-label="Pagination">
            <div class="lh-muted">{{ __('interface.page_of', ['current' => $prets->currentPage(), 'last' => $prets->lastPage()]) }}</div>
            <div class="flex gap-2">
                @if ($prets->onFirstPage())
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&laquo;</span>
                @else
                    <a href="{{ $prets->previousPageUrl() }}" class="lh-btn lh-btn-secondary lh-btn-sm">&laquo;</a>
                @endif

                @if ($prets->hasMorePages())
                    <a href="{{ $prets->nextPageUrl() }}" class="lh-btn lh-btn-secondary lh-btn-sm">&raquo;</a>
                @else
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&raquo;</span>
                @endif
            </div>
        </nav>
    @endif
@endsection
