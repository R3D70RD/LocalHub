@extends('layouts.app')

@section('title', $titre)

@section('content')
    <div class="mx-auto max-w-2xl">
        <h1 class="lh-page-title mb-6">{{ $titre }}</h1>

        <div class="lh-card">
            <form method="post" action="{{ $action }}" class="space-y-5">
                @csrf
                @if ($methode !== 'POST')
                    @method($methode)
                @endif

                @include($formPartial, ['entite' => $entite])

                <div class="flex items-center gap-3 border-t border-slate-100 pt-4">
                    <button type="submit" class="lh-btn">
                        {{ __('interface.save') }}
                    </button>
                    <a href="{{ $retour }}" class="text-sm lh-muted hover:text-slate-900">
                        {{ __('interface.cancel') }}
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
