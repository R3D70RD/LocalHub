@extends('layouts.app')

@section('title', __('interface.my_loans'))

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="lh-page-title">{{ $pret->outil?->titre }}</h1>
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
        <span class="lh-chip lh-chip-accent shrink-0">{{ __('interface.statut_'.$pret->statut->value) }}</span>
    </div>

    <section class="lh-card">
        <dl class="grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide lh-faint">{{ __('interface.loan_tool') }}</dt>
                <dd class="mt-1 font-medium text-slate-900">
                    <a href="{{ route('outils.show', $pret->outil) }}" class="hover:underline">
                        {{ $pret->outil?->titre }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide lh-faint">{{ __('interface.loan_period') }}</dt>
                <dd class="mt-1 font-medium text-slate-900">
                    {{ $pret->date_debut?->toDateString() }} → {{ $pret->date_fin?->toDateString() }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide lh-faint">{{ __('interface.status') }}</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ __('interface.statut_'.$pret->statut->value) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide lh-faint">Version</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $pret->version }}</dd>
            </div>
        </dl>

        @if ($pret->message)
            <p class="lh-subtle mt-4 p-3 text-sm text-slate-700">{{ $pret->message }}</p>
        @endif

        @if ($actions !== [])
            <div class="mt-6 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                @foreach ($actions as $action)
                    <form method="post" action="{{ route('prets.transition', $pret) }}">
                        @csrf
                        <input type="hidden" name="action" value="{{ $action }}">
                        <input type="hidden" name="version" value="{{ $pret->version }}">
                        <button type="submit" class="lh-btn lh-btn-sm">
                            {{ __('interface.action_'.$action) }}
                        </button>
                    </form>
                @endforeach
            </div>
        @endif

        @error('action') <p class="mt-3 text-sm text-rose-600">{{ $message }}</p> @enderror
    </section>

    @if ($peutNoter && ! $avisExistant)
        <section class="lh-card mt-6">
            <h2 class="lh-section-title">{{ __('interface.loan_review') }}</h2>
            <form method="post" action="{{ route('prets.avis.store', $pret) }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="note" class="block text-sm font-medium text-slate-700">{{ __('interface.review_note') }}</label>
                    <select id="note" name="note" class="mt-1 lh-input">
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}" @selected((int) old('note', 5) === $i)>{{ $i }} / 5</option>
                        @endfor
                    </select>
                    @error('note') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="commentaire" class="block text-sm font-medium text-slate-700">{{ __('interface.review_comment') }}</label>
                    <textarea id="commentaire" name="commentaire" rows="3"
                              class="mt-1 lh-input">{{ old('commentaire') }}</textarea>
                    @error('commentaire') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="lh-btn">{{ __('interface.submit_review') }}</button>
            </form>
        </section>
    @endif

    <section class="lh-card mt-6">
        <h2 class="lh-section-title">{{ __('interface.chat') }}</h2>

        <div class="mt-4 space-y-3">
            @forelse ($pret->messages as $message)
                @php($estMoi = (int) $message->id_expediteur === (int) auth()->id())
                <div class="flex {{ $estMoi ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[85%] rounded-2xl px-4 py-3 text-sm {{ $estMoi ? 'bg-[color:var(--lh-accent-soft)] text-[color:var(--lh-accent-text)]' : 'lh-subtle text-slate-700' }}">
                        <p class="text-xs font-semibold {{ $estMoi ? '' : 'text-slate-800' }}">
                            @if ($message->expediteur)
                                <a href="{{ route('utilisateurs.show', $message->expediteur) }}" class="hover:underline">{{ $message->expediteur->nomComplet() }}</a>
                            @endif
                            <span class="ml-2 text-[10px] font-normal lh-faint">{{ $message->created_at?->diffForHumans() }}</span>
                        </p>
                        <p class="mt-1 whitespace-pre-line">{{ $message->contenu }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm lh-muted">{{ __('interface.no_messages') }}</p>
            @endforelse
        </div>

        <form method="post" action="{{ route('prets.messages.store', $pret) }}" class="mt-5 space-y-3 border-t border-slate-100 pt-4">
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

    <div class="mt-6">
        <a href="{{ route('prets.index') }}" class="lh-link text-sm">
            &larr; {{ __('interface.my_loans') }}
        </a>
    </div>
@endsection
