@extends('layouts.app')

@section('title', 'Administration')

@section('content')
    <div class="mb-6">
        <h1 class="lh-page-title">Tableau de bord</h1>
        <p class="mt-1 text-sm lh-muted">Vue d'ensemble de la plateforme.</p>
    </div>

    @php
        $couleurs = [
            'indigo' => 'var(--lh-accent)',
            'emerald' => 'var(--lh-secondary)',
            'sky' => 'var(--lh-accent-text)',
            'amber' => 'var(--lh-accent)',
        ];
    @endphp

    <section class="grid grid-cols-2 gap-4 md:grid-cols-4">
        @foreach ([
            ['label' => 'Utilisateurs', 'value' => $stats['users'], 'color' => 'indigo'],
            ['label' => 'Publications', 'value' => $stats['publications'], 'color' => 'emerald'],
            ['label' => 'Prêts', 'value' => $stats['prets'], 'color' => 'sky'],
            ['label' => 'Images', 'value' => $stats['images'], 'color' => 'amber'],
        ] as $card)
            <div class="lh-card">
                <p class="text-xs font-semibold uppercase tracking-wider lh-faint">{{ $card['label'] }}</p>
                <p class="lh-brand mt-2 text-3xl font-extrabold" style="color: {{ $couleurs[$card['color']] }}">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </section>

    <section class="lh-card mt-8">
        <h2 class="lh-section-title">Publications par mois</h2>
        <div class="mt-4 h-72">
            <canvas id="publicationsChart"
                    data-labels='@json($chartLabels)'
                    data-values='@json($chartValues)'></canvas>
        </div>
    </section>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="lh-card">
            <h2 class="lh-section-title">Derniers utilisateurs</h2>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @forelse ($derniersUtilisateurs as $u)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <span class="text-slate-800">{{ $u->prenom }} {{ $u->nom }}</span>
                        <span class="truncate text-xs lh-muted">{{ $u->courriel }}</span>
                    </li>
                @empty
                    <li class="py-2.5 lh-muted">Aucun utilisateur.</li>
                @endforelse
            </ul>
        </section>

        <section class="lh-card">
            <h2 class="lh-section-title">Dernières publications</h2>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @forelse ($dernieresPublications as $p)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <a href="{{ route('publications.show', $p) }}" class="truncate text-slate-800 hover:underline">
                            {{ \Illuminate\Support\Str::limit($p->titre, 50) }}
                        </a>
                        <span class="ml-3 shrink-0 text-xs lh-muted">{{ $p->utilisateur?->nom }}</span>
                    </li>
                @empty
                    <li class="py-2.5 lh-muted">Aucune publication.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="lh-card mt-8">
        <h2 class="lh-section-title">Images</h2>
        @if ($images->isEmpty())
            <p class="mt-3 text-sm lh-muted">Aucune image.</p>
        @else
            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
                @foreach ($images as $image)
                    <div class="overflow-hidden rounded-lg border border-slate-200">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}"
                             alt="{{ $image->titre }}"
                             class="h-32 w-full object-cover">
                        <div class="flex items-center justify-between gap-2 p-2 text-xs">
                            <span class="truncate lh-muted">{{ \Illuminate\Support\Str::limit($image->titre, 20) }}</span>
                            <form method="post" action="{{ route('admin.images.destroy', $image) }}"
                                  onsubmit="return confirm('Supprimer cette image ?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="lh-link text-rose-600 hover:underline">Suppr.</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection

@push('scripts')
    @vite('resources/js/admin.js')
@endpush
