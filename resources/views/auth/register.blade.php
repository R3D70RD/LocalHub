@extends('layouts.app')

@section('title', __('interface.nav_register'))

@section('content')
    <div class="auth-wrapper">
        <div class="auth-card">
            <header class="auth-header">
                <div class="mb-4 flex justify-center">
                    <span class="lh-brand-mark" aria-hidden="true">LH</span>
                </div>
                <h1>{{ __('auth.register_title') }}</h1>
                <p class="auth-subtitle">{{ __('auth.register_subtitle') }}</p>
            </header>

            <form method="post" action="{{ route('register.store') }}" novalidate>
                @csrf

                <div class="form-group">
                    <label for="nom">{{ __('auth.last_name') }}</label>
                    <input id="nom" name="nom" type="text"
                           value="{{ old('nom') }}"
                           autocomplete="family-name" required>
                    @error('nom') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="prenom">{{ __('auth.first_name') }}</label>
                    <input id="prenom" name="prenom" type="text"
                           value="{{ old('prenom') }}"
                           autocomplete="given-name" required>
                    @error('prenom') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="courriel">{{ __('auth.email') }}</label>
                    <input id="courriel" name="courriel" type="email"
                           value="{{ old('courriel') }}"
                           autocomplete="email" required>
                    @error('courriel') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="id_ville">{{ __('auth.city') }}</label>
                    <select id="id_ville" name="id_ville" required>
                        <option value="" disabled @selected(old('id_ville') === null)>{{ __('auth.choose_city') }}</option>
                        @foreach ($villes as $ville)
                            <option value="{{ $ville->id_ville }}" @selected((string) old('id_ville') === (string) $ville->id_ville)>
                                {{ $ville->nom_fr }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_ville') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="id_quartier">{{ __('auth.neighbourhood_optional') }}</label>
                    <select id="id_quartier" name="id_quartier">
                        <option value="">{{ __('auth.city_only') }}</option>
                        @foreach ($villes as $ville)
                            @foreach ($ville->quartiers as $quartier)
                                <option value="{{ $quartier->id_quartier }}"
                                        data-ville="{{ $ville->id_ville }}"
                                        @selected((string) old('id_quartier') === (string) $quartier->id_quartier)>
                                    {{ $ville->nom_fr }} — {{ $quartier->nom_fr }}
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                    @error('id_quartier') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="telephone">{{ __('auth.phone') }}</label>
                    <input id="telephone" name="telephone" type="tel"
                           value="{{ old('telephone') }}"
                           autocomplete="tel" maxlength="30">
                    @error('telephone') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="bio">{{ __('auth.bio') }}</label>
                    <textarea id="bio" name="bio" rows="3" maxlength="1000">{{ old('bio') }}</textarea>
                    @error('bio') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="mot_de_passe">{{ __('auth.password') }}</label>
                    <input id="mot_de_passe" name="mot_de_passe" type="password"
                           autocomplete="new-password" required>
                    @error('mot_de_passe') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="mot_de_passe_confirmation">{{ __('auth.password_confirmation') }}</label>
                    <input id="mot_de_passe_confirmation" name="mot_de_passe_confirmation" type="password"
                           autocomplete="new-password" required>
                </div>

                <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
@error('g-recaptcha-response') <p class="form-error">{{ $message }}</p> @enderror


                <button type="submit" class="btn-primary">{{ __('auth.create_account') }}</button>
            </form>

            <p class="auth-footer">
                {{ __('auth.have_account') }} <a href="{{ route('login') }}">{{ __('auth.sign_in_link') }}</a>
            </p>
        </div>
    </div>
@endsection

@push('scripts')
    @if (config('services.recaptcha.site_key'))
        {{-- Sans ce script, le widget .g-recaptcha reste invisible. --}}
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif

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
