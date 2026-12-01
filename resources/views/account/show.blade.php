@extends('layouts.app')

@section('title', __('interface.nav_account'))

@section('content')
    <div class="mb-6 flex items-center gap-4">
        @include('partials.avatar', ['utilisateur' => $user, 'classe' => 'h-12 w-12 text-base'])
        <div>
            <h1 class="lh-page-title">{{ $user->nomComplet() }}</h1>
            <p class="mt-1 text-sm lh-muted">{{ $user->courriel }}</p>
            @if ($user->ville)
                <p class="mt-1 text-xs lh-faint">
                    📍 {{ $user->quartier?->nom_fr ?? $user->ville->nom_fr }} · {{ $user->ville->nom_fr }}
                </p>
            @endif
        </div>
    </div>

    {{-- Profil : photo, bio --}}
    <section class="lh-card">
        <h2 class="lh-section-title">{{ __('interface.edit_profile') }}</h2>

        <form method="post" action="{{ route('account.profile.update') }}" enctype="multipart/form-data"
              class="mt-4 max-w-xl space-y-4">
            @csrf

            <div class="flex items-center gap-4">
                @include('partials.avatar', ['utilisateur' => $user, 'classe' => 'h-16 w-16 text-lg'])
                <div class="min-w-0 flex-1">
                    <label for="avatar" class="mb-1 block text-sm font-medium text-slate-700">
                        {{ __('interface.profile_picture') }}
                    </label>
                    <input type="file" name="avatar" id="avatar" accept="image/png,image/jpeg,image/webp"
                           class="lh-input file:mr-3 file:rounded-md file:border-0 file:bg-[color:var(--lh-accent-soft)] file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-[color:var(--lh-accent-text)]">
                    <p class="mt-1 text-xs lh-faint">{{ __('interface.profile_picture_hint') }}</p>
                    @error('avatar') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror

                    @if ($user->avatar_path)
                        <label class="mt-2 inline-flex items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" name="remove_avatar" value="1">
                            {{ __('interface.remove_profile_picture') }}
                        </label>
                    @endif
                </div>
            </div>

            <div>
                <label for="bio" class="mb-1 block text-sm font-medium text-slate-700">{{ __('interface.bio') }}</label>
                <textarea name="bio" id="bio" rows="4" maxlength="1000" class="lh-input"
                          placeholder="{{ __('interface.bio_placeholder') }}">{{ old('bio', $user->bio) }}</textarea>
                @error('bio') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="lh-btn">{{ __('interface.save') }}</button>
        </form>
    </section>

    {{-- Localisation --}}
    <section class="lh-card mt-6">
        <h2 class="lh-section-title">{{ __('interface.my_location') }}</h2>
        <p class="mt-1 text-sm lh-muted">{{ __('interface.location_hint') }}</p>

        <form method="post" action="{{ route('account.localisation.update') }}" class="mt-4 max-w-xl space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="id_ville" class="mb-1 block text-sm font-medium text-slate-700">{{ __('interface.city') }}</label>
                <select name="id_ville" id="id_ville" class="lh-input" required>
                    @foreach ($villes as $ville)
                        <option value="{{ $ville->id_ville }}" @selected((string) old('id_ville', $user->id_ville) === (string) $ville->id_ville)>
                            {{ $ville->nom_fr }}
                        </option>
                    @endforeach
                </select>
                @error('id_ville') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="id_quartier" class="mb-1 block text-sm font-medium text-slate-700">{{ __('interface.neighbourhood') }}</label>
                <select name="id_quartier" id="id_quartier" class="lh-input">
                    <option value="">{{ __('interface.city_only') }}</option>
                    @foreach ($villes as $ville)
                        @foreach ($ville->quartiers as $quartier)
                            <option value="{{ $quartier->id_quartier }}"
                                    data-ville="{{ $ville->id_ville }}"
                                    @selected((string) old('id_quartier', $user->id_quartier) === (string) $quartier->id_quartier)>
                                {{ $ville->nom_fr }} — {{ $quartier->nom_fr }}
                            </option>
                        @endforeach
                    @endforeach
                </select>
                @error('id_quartier') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="lh-btn">{{ __('interface.save') }}</button>
        </form>
    </section>

    {{-- Publications --}}
    <section class="lh-card mt-6">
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

    {{-- Paramètres du compte : section isolée --}}
    <div class="mt-10 border-t border-slate-200 pt-8">
        <h2 class="text-lg font-bold text-slate-900">{{ __('interface.account_settings') }}</h2>
        <p class="mt-1 text-sm lh-muted">{{ __('interface.account_settings_intro') }}</p>

        <section class="lh-card mt-4">
            <h3 class="lh-section-title">{{ __('interface.blocked_users') }}</h3>
            <div class="mt-4 space-y-3">
                @forelse ($bloques as $blocage)
                    <div class="lh-subtle flex items-center justify-between gap-3 p-3">
                        <span class="text-sm text-slate-800">
                            {{ $blocage->bloque?->nomComplet() }}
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
            <h3 class="lh-section-title">{{ __('interface.change_password') }}</h3>

            <form method="post" action="{{ route('account.password.update') }}" class="mt-4 max-w-xl space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="mb-1 block text-sm font-medium text-slate-700">{{ __('interface.current_password') }}</label>
                    <input type="password" name="current_password" id="current_password" required class="lh-input">
                    @error('current_password')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-slate-700">{{ __('interface.new_password') }}</label>
                    <input type="password" name="password" id="password" required class="lh-input">
                    @error('password')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">{{ __('interface.confirm_password') }}</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required class="lh-input">
                </div>

                <button type="submit" class="lh-btn">{{ __('interface.update_password') }}</button>
            </form>
        </section>

        <section class="lh-card mt-6 border-rose-200 bg-rose-50">
            <h3 class="lh-section-title text-rose-800">{{ __('interface.delete_account') }}</h3>
            <p class="mt-1 text-sm text-rose-700">{{ __('interface.delete_account_hint') }}</p>

            <form method="post" action="{{ route('account.destroy') }}" class="mt-4 max-w-xl space-y-4"
                  onsubmit="return confirm(@js(__('interface.confirm_delete_account')));">
                @csrf
                @method('DELETE')

                <div>
                    <label for="delete_password" class="mb-1 block text-sm font-medium text-rose-800">{{ __('interface.password') }}</label>
                    <input type="password" name="password" id="delete_password" required class="lh-input border-rose-300">
                    @error('password')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="lh-btn lh-btn-danger">
                    {{ __('interface.delete_account') }}
                </button>
            </form>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const ville = document.getElementById('id_ville');
            const quartier = document.getElementById('id_quartier');

            if (!ville || !quartier) {
                return;
            }

            const filtrer = () => {
                const choix = ville.value;

                Array.from(quartier.options).forEach((option) => {
                    if (!option.value) {
                        return;
                    }

                    const correspond = option.dataset.ville === choix;
                    option.hidden = !correspond;
                    option.disabled = !correspond;

                    if (!correspond && option.selected) {
                        quartier.value = '';
                    }
                });
            };

            ville.addEventListener('change', filtrer);
            filtrer();
        });
    </script>
@endpush
