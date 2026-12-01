@extends('layouts.app')

@section('title', __('interface.notifications'))

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <h1 class="lh-page-title">{{ __('interface.notifications') }}</h1>
        <form method="post" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="lh-link text-sm">
                {{ __('interface.mark_all_read') }}
            </button>
        </form>
    </div>

    <section class="space-y-3">
        @forelse ($notifications as $notification)
            <article class="lh-card lh-card-hover lh-fade-up {{ $notification->estLue() ? '' : 'lh-card-accent' }}">
                <div class="flex items-start justify-between gap-3">
                    <a href="{{ route('notifications.open', $notification) }}"
                       class="flex flex-1 items-start gap-3 rounded-lg text-sm text-slate-700 transition hover:opacity-80">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full {{ $notification->estLue() ? 'bg-slate-300' : 'lh-pulse bg-rose-600' }}" aria-hidden="true"></span>
                        <div>
                            <p class="font-medium text-slate-900">{{ $notification->type }}</p>
                            <p class="mt-1">
                                @if ($notification->data['titre_outil'] ?? null)
                                    {{ $notification->data['titre_outil'] }}
                                @endif
                                @if ($notification->data['titre'] ?? null)
                                    {{ $notification->data['titre'] }}
                                @endif
                                @if ($notification->data['statut'] ?? null)
                                    · {{ __('interface.statut_'.$notification->data['statut']) }}
                                @endif
                                @if ($notification->data['apercu'] ?? null)
                                    · {{ $notification->data['apercu'] }}
                                @endif
                            </p>
                            <p class="mt-1 text-xs lh-faint">{{ $notification->created_at?->diffForHumans() }}</p>
                        </div>
                    </a>
                    @if (! $notification->estLue())
                        <form method="post" action="{{ route('notifications.read', $notification) }}">
                            @csrf
                            <button type="submit" class="lh-link shrink-0 text-xs">
                                {{ __('interface.mark_read') }}
                            </button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="lh-card border-dashed text-center">
                <p class="text-sm lh-muted">{{ __('interface.no_notifications') }}</p>
            </div>
        @endforelse
    </section>

    @if ($notifications->lastPage() > 1)
        <nav class="mt-8 flex items-center justify-between text-sm" aria-label="Pagination">
            <div class="lh-muted">{{ __('interface.page_of', ['current' => $notifications->currentPage(), 'last' => $notifications->lastPage()]) }}</div>
            <div class="flex gap-2">
                @if ($notifications->onFirstPage())
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&laquo;</span>
                @else
                    <a href="{{ $notifications->previousPageUrl() }}" class="lh-btn lh-btn-secondary lh-btn-sm">&laquo;</a>
                @endif

                @if ($notifications->hasMorePages())
                    <a href="{{ $notifications->nextPageUrl() }}" class="lh-btn lh-btn-secondary lh-btn-sm">&raquo;</a>
                @else
                    <span class="lh-btn lh-btn-secondary lh-btn-sm pointer-events-none opacity-40">&raquo;</span>
                @endif
            </div>
        </nav>
    @endif
@endsection
