@php
    // Affiche la photo de profil si elle existe, sinon les initiales.
    // Variables attendues : $utilisateur (App\Models\User|null), $classe (chaîne CSS facultative).
    $utilisateur = $utilisateur ?? null;
    $classe = $classe ?? '';
    $url = $utilisateur?->avatarUrl();
@endphp

@if ($url)
    <img src="{{ $url }}"
         alt="{{ $utilisateur->nomComplet() }}"
         class="lh-avatar lh-avatar-img {{ $classe }}"
         loading="lazy">
@else
    <span class="lh-avatar {{ $classe }}" aria-hidden="true">{{ $utilisateur?->initiales() ?? '?' }}</span>
@endif
