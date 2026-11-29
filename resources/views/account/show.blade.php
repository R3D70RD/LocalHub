@extends('layouts.app')

@section('title', __('interface.nav_account'))

@section('content')
    <div class="mb-6 flex items-center gap-4">
        <span class="lh-avatar h-12 w-12 text-base" aria-hidden="true">
            {{ mb_substr($user->prenom ?? $user->nom ?? '?', 0, 1) }}
        </span>
        <div>
            <h1 class="lh-page-title">{{ __('interface.nav_account') }} : {{ $user->prenom }} {{ $user->nom }}</h1>
            <p class="mt-1 text-sm lh-muted">{{ $user->courriel }}</p>
        </div>
    </div>

    <section class="lh-card">
        <h2 class="lh-section-title">{{ __('interface.publications') }}</h2>
        <div class="mt-4 space-y-3">
            @forelse ($publications as $publication)
                <article class="lh-subtle flex flex-wrap items-center justify-between gap-3 p-3">
                    <a href="{{ route('publications.show', $publication) }}" class="font-medium text-slate-900 hover:underline">
                        {{ $publication->titre }}
                    </a>
                    <form method="post" action="{{ route('publications.destroy', $publication) }}"
                          onsubmit="return confirm(@js(__('interface.confirm_delete')));">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="lh-btn lh-btn-danger lh-btn-sm">
                            {{ __('interface.delete') }}
                        </button>
                    </form>
                </article>
            @empty
                <p class="text-sm lh-muted">{{ __('interface.no_publications') }}</p>
            @endforelse
        </div>
    </section>

    <section class="lh-card mt-6">
        <h2 class="lh-section-title">{{ __('interface.blocked_users') }}</h2>
        <div class="mt-4 space-y-3">
            @forelse ($bloques as $blocage)
                <div class="lh-subtle flex items-center justify-between gap-3 p-3">
                    <span class="text-sm text-slate-800">
                        {{ trim(($blocage->bloque?->prenom ?? '').' '.($blocage->bloque?->nom ?? '')) }}
                    </span>
                    <form method="post" action="{{ route('blocages.destroy', $blocage->bloque) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="lh-btn lh-btn-secondary lh-btn-sm">{{ __('interface.unblock_user') }}</button>
                    </form>
                </div>
            @empty
                <p class="text-sm lh-muted">{{ __('interface.no_blocked_users') }}</p>
            @endforelse
        </div>
    </section>

    <section class="lh-card mt-6">
        <h2 class="lh-section-title">{{ __('auth.change_password') }}</h2>

        <form method="post" action="{{ route('account.password.update') }}" class="mt-4 max-w-xl space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="mb-1 block text-sm font-medium text-slate-700">{{ __('auth.current_password') }}</label>
                <input type="password" name="current_password" id="current_password" required
                       class="lh-input">
                @error('current_password')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-slate-700">{{ __('auth.new_password') }}</label>
                <input type="password" name="password" id="password" required
                       class="lh-input">
                @error('password')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">{{ __('auth.confirm_password') }}</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required
                       class="lh-input">
            </div>

            <button type="submit" class="lh-btn">
                {{ __('auth.update_password') }}
            </button>
        </form>
    </section>

    <section class="lh-card mt-6 border-rose-200 bg-rose-50">
        <h2 class="lh-section-title text-rose-800">{{ __('auth.delete_account') }}</h2>
        <p class="mt-1 text-sm text-rose-700">{{ __('auth.delete_account_hint') }}</p>

        <form method="post" action="{{ route('account.destroy') }}" class="mt-4 max-w-xl space-y-4"
              onsubmit="return confirm(@js(__('auth.confirm_delete_account')));">
            @csrf
            @method('DELETE')

            <div>
                <label for="delete_password" class="mb-1 block text-sm font-medium text-rose-800">{{ __('auth.password') }}</label>
                <input type="password" name="password" id="delete_password" required
                       class="lh-input border-rose-300">
                @error('password')
                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="lh-btn lh-btn-danger">
                {{ __('auth.delete_account') }}
            </button>
        </form>
    </section>
@endsection
