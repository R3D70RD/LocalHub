@extends('layouts.app')

@section('title', __('interface.conversations'))

@section('content')
    @php($autre = $conversation->membres->first(fn ($membre) => (int) $membre->id_utilisateur !== (int) auth()->id()))

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            @include('partials.avatar', ['utilisateur' => $autre?->utilisateur])
            <div>
                <h1 class="lh-page-title text-xl">
                    {{ __('interface.conversation_with', ['name' => $autre?->utilisateur?->nomComplet() ?? '']) }}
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
                    <div class="group max-w-[85%] rounded-2xl px-4 py-3 text-sm {{ $message->trashed() ? 'lh-subtle italic text-slate-400' : ($estMoi ? 'bg-[color:var(--lh-accent-soft)] text-[color:var(--lh-accent-text)]' : 'lh-subtle text-slate-700') }}">
                        <p class="flex flex-wrap items-center gap-x-2 text-xs font-semibold {{ $estMoi && ! $message->trashed() ? '' : 'text-slate-800' }}">
                            <span>{{ trim(($message->expediteur?->prenom ?? '').' '.($message->expediteur?->nom ?? '')) }}</span>
                            <span class="text-[10px] font-normal lh-faint">{{ $message->created_at?->diffForHumans() }}</span>
                            @if ($estMoi && ! $message->trashed())
                                <form method="post"
                                      action="{{ route('conversations.messages.destroy', [$conversation, $message->id_message]) }}"
                                      class="ml-auto opacity-0 transition group-hover:opacity-100 focus-within:opacity-100"
                                      onsubmit="return confirm(@js(__('interface.confirm_delete_message')));">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[10px] font-medium text-rose-600 hover:underline">
                                        {{ __('interface.delete') }}
                                    </button>
                                </form>
                            @endif
                        </p>
                        <p class="mt-1 whitespace-pre-line">
                            {{ $message->trashed() ? __('interface.message_deleted') : $message->contenu }}
                        </p>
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
