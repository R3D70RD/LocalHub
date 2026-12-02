@extends('layouts.app')

@section('title', __('auth.login_title'))

@section('content')
    <div class="auth-wrapper">
        <div class="auth-card">
            <header class="auth-header">
                <div class="mb-4 flex justify-center">
                    <span class="lh-brand-mark" aria-hidden="true">LH</span>
                </div>
                <h1>{{ __('auth.login_title') }}</h1>
                <p class="auth-subtitle">{{ __('auth.login_subtitle') }}</p>
            </header>

            <form method="post" action="{{ route('login.store') }}" novalidate>
                @csrf

                <div class="form-group">
                    <label for="courriel">{{ __('auth.email') }}</label>
                    <input id="courriel" name="courriel" type="email"
                           value="{{ old('courriel') }}"
                           autocomplete="email" required>
                    @error('courriel') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="mot_de_passe">{{ __('auth.password') }}</label>
                    <input id="mot_de_passe" name="mot_de_passe" type="password"
                           autocomplete="current-password" required>
                    @error('mot_de_passe') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn-primary">{{ __('auth.sign_in') }}</button>
            </form>

            <p class="auth-footer">
                {{ __('auth.no_account') }} <a href="{{ route('register') }}">{{ __('interface.nav_register') }}</a>
            </p>
        </div>
    </div>
@endsection
