@extends('layouts.app')

@section('title', __('interface.nav_admin'))

@section('content')
    <div class="mb-6">
        <h1 class="lh-page-title">{{ __('admin.dashboard') }}</h1>
        <p class="mt-1 text-sm lh-muted">{{ __('admin.overview') }}</p>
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
            ['label' => __('admin.users'), 'value' => $stats['users'], 'color' => 'indigo'],
            ['label' => __('admin.publications'), 'value' => $stats['publications'], 'color' => 'emerald'],
            ['label' => __('admin.loans'), 'value' => $stats['prets'], 'color' => 'sky'],
            ['label' => __('admin.images'), 'value' => $stats['images'], 'color' => 'amber'],
        ] as $card)
            <div class="lh-card">
                <p class="text-xs font-semibold uppercase tracking-wider lh-faint">{{ $card['label'] }}</p>
                <p class="lh-brand mt-2 text-3xl font-extrabold" style="color: {{ $couleurs[$card['color']] }}">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </section>

    <section class="lh-card mt-8">
        <h2 class="lh-section-title">{{ __('admin.posts_per_month') }}</h2>
        <div class="mt-4 h-72">
            <canvas id="publicationsChart"
                    data-labels='@json($chartLabels)'
                    data-values='@json($chartValues)'></canvas>
        </div>
    </section>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="lh-card">
            <h2 class="lh-section-title">{{ __('admin.latest_users') }}</h2>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @forelse ($derniersUtilisateurs as $u)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <span class="text-slate-800">{{ $u->prenom }} {{ $u->nom }}</span>
                        <span class="truncate text-xs lh-muted">{{ $u->courriel }}</span>
                    </li>
                @empty
                    <li class="py-2.5 lh-muted">{{ __('admin.no_users') }}</li>
                @endforelse
            </ul>
        </section>

        <section class="lh-card">
            <h2 class="lh-section-title">{{ __('admin.latest_publications') }}</h2>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @forelse ($dernieresPublications as $p)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <a href="{{ route('publications.show', $p) }}" class="truncate text-slate-800 hover:underline">
                            {{ \Illuminate\Support\Str::limit($p->titre, 50) }}
                        </a>
                        <span class="ml-3 shrink-0 text-xs lh-muted">{{ $p->utilisateur?->nom }}</span>
                    </li>
                @empty
                    <li class="py-2.5 lh-muted">{{ __('admin.no_publications') }}</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="lh-card mt-8">
        <h2 class="lh-section-title">{{ __('admin.images') }}</h2>
        @if ($images->isEmpty())
            <p class="mt-3 text-sm lh-muted">{{ __('admin.no_images') }}</p>
        @else
            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
                @foreach ($images as $image)
                    <div class="overflow-hidden rounded-lg border border-slate-200">
                        <img src="{{ $image->url() }}"
                             alt="{{ $image->alt ?? $image->cible?->titre }}"
                             class="h-32 w-full object-cover">
                        <div class="flex items-center justify-between gap-2 p-2 text-xs">
                            <span class="truncate lh-muted">{{ \Illuminate\Support\Str::limit($image->cible?->titre ?? $image->alt ?? '—', 20) }}</span>
                            <form method="post" action="{{ route('admin.images.destroy', $image) }}"
                                  onsubmit="return confirm(@js(__('admin.confirm_delete_image')));">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="lh-link text-rose-600 hover:underline">{{ __('admin.delete_short') }}</button>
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
