@extends('layouts.app')

@section('title', 'Accès refusé')

@section('content')
    <div class="lh-card mx-auto max-w-lg p-8 text-center">
        <p class="lh-brand text-5xl font-extrabold text-rose-600">403</p>
        <h1 class="lh-page-title mt-4 text-xl">Accès refusé</h1>
        <p class="mt-2 text-sm lh-muted">
            Vous n'avez pas la permission d'accéder à cette page.
        </p>
        <a href="{{ route('publications.index') }}" class="lh-btn mt-6">
            Retour aux publications
        </a>
    </div>
@endsection
