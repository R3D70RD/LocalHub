@extends('layouts.app')

@section('title', $publication->titre)

@section('content')
    <article class="lh-card lh-fade-up">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="lh-page-title">{{ $publication->titre }}</h1>
                <p class="mt-1 text-sm lh-muted">
                    {{ __('interface.by_author', ['name' => '']) }}
                    @if ($publication->utilisateur)
                        <a href="{{ route('utilisateurs.show', $publication->utilisateur) }}" class="font-medium text-slate-700 hover:underline">{{ $publication->utilisateur->nomComplet() }}</a>
                    @endif
                    @if ($publication->date_creation)
                        · {{ $publication->date_creation->diffForHumans() }}
                    @endif
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    <span class="lh-chip">
                        {{ __('interface.scope_'.$publication->portee->value) }}
                    </span>
                    @if ($publication->category)
                        <span class="lh-chip lh-chip-accent">
                            {{ $publication->category->nom }}
                        </span>
                    @endif
                </div>
            </div>

            @canany(['update', 'delete'], $publication)
                <div class="flex items-center gap-2">
                    @can('update', $publication)
                        <a href="{{ route('publications.edit', $publication) }}"
                           class="lh-btn lh-btn-secondary lh-btn-sm">
                            {{ __('interface.edit') }}
                        </a>
                    @endcan
                    @can('delete', $publication)
                        <form method="post" action="{{ route('publications.destroy', $publication) }}"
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

        @if ($publication->medias->isNotEmpty())
            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                @foreach ($publication->medias as $media)
                    <div class="relative">
                        <img src="{{ $media->url() }}" alt="{{ $publication->titre }}"
                             class="max-h-96 w-full rounded-lg object-cover">
                        @can('update', $publication)
                            <form method="post" action="{{ route('medias.destroy', $media) }}"
                                  class="absolute right-2 top-2"
                                  onsubmit="return confirm('{{ __('interface.delete_image') }} ?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="lh-btn lh-btn-secondary lh-btn-sm shadow">
                                    {{ __('interface.delete_image') }}
                                </button>
                            </form>
                        @endcan
                    </div>
                @endforeach
            </div>
        @endif

        <p class="mt-6 whitespace-pre-line text-sm text-slate-700">{{ $publication->description }}</p>

        @include('publications._traduction')

        <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
            @auth
                @foreach (['j_aime' => '👍', 'utile' => '💡', 'merci' => '🙏'] as $type => $emoji)
                    @php($actif = in_array($type, $reactionsUtilisateur, true))
                    <form method="post" action="{{ route('publications.reactions.toggle', $publication) }}">
                        @csrf
                        <input type="hidden" name="type" value="{{ $type }}">
                        <button type="submit"
                                class="lh-chip px-3 py-1.5 text-sm {{ $actif ? 'lh-chip-accent' : '' }}">
                            {{ $emoji }} {{ __('interface.reaction_'.$type) }}
                            <span class="ml-1 font-semibold">{{ $compteursReactions[$type] ?? 0 }}</span>
                        </button>
                    </form>
                @endforeach
            @else
                <span class="lh-chip">👍 {{ $publication->reactions->count() }}</span>
            @endauth
        </div>

        @auth
            <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4 text-sm">
                @if ($suivi)
                    <form method="post" action="{{ route('publications.ne-plus-suivre', $publication) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="lh-btn lh-btn-secondary lh-btn-sm">{{ __('interface.unfollow') }}</button>
                    </form>
                @else
                    <form method="post" action="{{ route('publications.suivre', $publication) }}">
                        @csrf
                        <button type="submit" class="lh-btn lh-btn-secondary lh-btn-sm">{{ __('interface.follow') }}</button>
                    </form>
                @endif

                @if ((int) auth()->id() !== (int) $publication->id_utilisateur && $publication->utilisateur)
                    @if ($bloqueAuteur)
                        <form method="post" action="{{ route('blocages.destroy', $publication->utilisateur) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="lh-btn lh-btn-secondary lh-btn-sm">{{ __('interface.unblock_user') }}</button>
                        </form>
                    @else
                        <form method="post" action="{{ route('blocages.store', $publication->utilisateur) }}">
                            @csrf
                            <button type="submit" class="lh-btn lh-btn-secondary lh-btn-sm">{{ __('interface.block_user') }}</button>
                        </form>
                    @endif
                @endif
            </div>

            <details class="mt-4 text-sm">
                <summary class="cursor-pointer text-slate-500 hover:text-slate-800">{{ __('interface.report') }}</summary>
                <form method="post" action="{{ route('signalements.store') }}" class="mt-3 space-y-3">
                    @csrf
                    <input type="hidden" name="cible_type" value="publication">
                    <input type="hidden" name="cible_id" value="{{ $publication->id_publication }}">
                    <select name="motif" class="lh-input">
                        <option value="spam">{{ __('interface.report_reason_spam') }}</option>
                        <option value="harcelement">{{ __('interface.report_reason_harcelement') }}</option>
                        <option value="contenu_illegal">{{ __('interface.report_reason_contenu_illegal') }}</option>
                        <option value="autre">{{ __('interface.report_reason_autre') }}</option>
                    </select>
                    <textarea name="description" rows="2" placeholder="{{ __('interface.report_details') }}"
                              class="lh-input"></textarea>
                    @error('motif') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                    <button type="submit" class="lh-btn">{{ __('interface.send_report') }}</button>
                </form>
            </details>
        @endauth
    </article>

    <section class="mt-8 lh-card">
        <h2 class="lh-section-title">
            {{ __('interface.comments') }} ({{ $publication->commentaires->count() }})
        </h2>

        <div class="mt-4 space-y-3">
            @forelse ($publication->commentaires as $commentaire)
                <div class="lh-subtle flex gap-3 p-3">
                    @include('partials.avatar', ['utilisateur' => $commentaire->utilisateur])
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-slate-800">
                            @if ($commentaire->utilisateur)
                                <a href="{{ route('utilisateurs.show', $commentaire->utilisateur) }}" class="hover:underline">{{ $commentaire->utilisateur->nomComplet() }}</a>
                            @endif
                            <span class="ml-2 text-xs font-normal lh-faint">
                                {{ $commentaire->created_at?->diffForHumans() }}
                            </span>
                        </p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $commentaire->contenu }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('interface.no_comments') }}</p>
            @endforelse
        </div>

        @auth
            <form method="post" action="{{ route('publications.commentaires.store', $publication) }}" class="mt-5 space-y-3">
                @csrf
                <div>
                    <label for="contenu" class="sr-only">{{ __('interface.comment_placeholder') }}</label>
                    <textarea id="contenu" name="contenu" rows="3" required maxlength="2000"
                              placeholder="{{ __('interface.comment_placeholder') }}"
                              class="lh-input">{{ old('contenu') }}</textarea>
                    @error('contenu') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <button type="submit"
                        class="lh-btn">
                    {{ __('interface.send_comment') }}
                </button>
            </form>
        @endauth
    </section>

    <div class="mt-6">
        <a href="{{ route('publications.index') }}" class="lh-link text-sm">
            &larr; {{ __('interface.back') }}
        </a>
    </div>
@endsection
