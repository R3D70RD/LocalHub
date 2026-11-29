@extends('layouts.app')

@section('title', __('interface.conversations'))

@section('content')
    @php($autre = $conversation->membres->first(fn ($membre) => (int) $membre->id_utilisateur !== (int) auth()->id()))

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="lh-avatar" aria-hidden="true">
                {{ mb_substr($autre?->utilisateur?->prenom ?? $autre?->utilisateur?->nom ?? '?', 0, 1) }}
            </span>
            <div>
                <h1 class="lh-page-title text-xl">
                    {{ __('interface.conversation_with', ['name' => trim(($autre?->utilisateur?->prenom ?? '').' '.($autre?->utilisateur?->nom ?? ''))]) }}
                </h1>
                <p class="mt-1 text-xs lh-muted">{{ __('interface.nav_messages') }}</p>
            </div>
        </div>
        <a href="{{ route('conversations.index') }}" class="lh-link text-sm">&larr; {{ __('interface.back') }}</a>
    </div>

    <section class="lh-card">
        <div class="space-y-3">
            @forelse ($conversation->messages as $message)
                @php($estMoi = (int) $message->id_expediteur === (int) auth()->id())
                <div class="flex {{ $estMoi ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[85%] rounded-2xl px-4 py-3 text-sm {{ $estMoi ? 'bg-[color:var(--lh-accent-soft)] text-[color:var(--lh-accent-text)]' : 'lh-subtle text-slate-700' }}">
                        <p class="text-xs font-semibold {{ $estMoi ? '' : 'text-slate-800' }}">
                            {{ trim(($message->expediteur?->prenom ?? '').' '.($message->expediteur?->nom ?? '')) }}
                            <span class="ml-2 text-[10px] font-normal lh-faint">{{ $message->created_at?->diffForHumans() }}</span>
                        </p>
                        <p class="mt-1 whitespace-pre-line">{{ $message->contenu }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm lh-muted">{{ __('interface.no_messages') }}</p>
            @endforelse
        </div>

        <form method="post" action="{{ route('conversations.messages.store', $conversation) }}" class="mt-5 space-y-3 border-t border-slate-100 pt-4">
            @csrf
            <textarea name="contenu" rows="3" required maxlength="2000"
                      placeholder="{{ __('interface.message_placeholder') }}"
                      class="lh-input">{{ old('contenu') }}</textarea>
            @error('contenu') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
            <button type="submit" class="lh-btn">
                {{ __('interface.send_message') }}
            </button>
        </form>
    </section>
@endsection
