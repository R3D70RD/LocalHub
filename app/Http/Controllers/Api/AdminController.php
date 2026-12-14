<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\Pret;
use App\Models\Publication;
use App\Models\User;
use App\Services\PublicationService;
use Illuminate\Http\JsonResponse;

class AdminController extends Controller
{
    public function __construct(private readonly PublicationService $publications) {}

    /**
     * Tableau de bord d'administration (statistiques, graphique, dernières
     * entrées et médias), équivalent JSON de la page Web.
     */
    public function index(): JsonResponse
    {
        $stats = [
            'users' => User::count(),
            'publications' => Publication::count(),
            'prets' => Pret::count(),
            'images' => Media::query()->where('type', 'image')->count(),
        ];

        $publicationsParMois = Publication::query()
            ->whereNotNull('date_creation')
            ->where('date_creation', '>=', now()->subMonths(11)->startOfMonth())
            ->get(['date_creation'])
            ->groupBy(fn (Publication $publication) => $publication->date_creation?->format('Y-m'))
            ->map->count();

        $labels = [];
        $values = [];
        for ($i = 11; $i >= 0; $i--) {
            $mois = now()->subMonths($i)->format('Y-m');
            $labels[] = now()->subMonths($i)->translatedFormat('M Y');
            $values[] = (int) ($publicationsParMois[$mois] ?? 0);
        }

        $derniersUtilisateurs = User::query()
            ->orderByDesc('id_utilisateur')
            ->limit(10)
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id_utilisateur,
                'nom' => $user->nom,
                'prenom' => $user->prenom,
                'courriel' => $user->courriel,
                'role' => $user->role,
                'cree_le' => $user->created_at?->toIso8601String(),
            ])->values();

        $dernieresPublications = Publication::query()
            ->with('utilisateur:id_utilisateur,nom,prenom')
            ->latest('date_creation')
            ->limit(10)
            ->get()
            ->map(fn (Publication $publication) => [
                'id' => $publication->id_publication,
                'titre' => $publication->titre,
                'statut' => $publication->statut,
                'auteur' => $publication->utilisateur ? [
                    'id' => $publication->utilisateur->id_utilisateur,
                    'nom' => $publication->utilisateur->nom,
                    'prenom' => $publication->utilisateur->prenom,
                ] : null,
                'cree_le' => $publication->date_creation?->toIso8601String(),
            ])->values();

        $images = Media::query()
            ->where('type', 'image')
            ->with('cible')
            ->latest()
            ->limit(50)
            ->get();

        return response()->json([
            'data' => [
                'stats' => $stats,
                'graphique' => [
                    'labels' => $labels,
                    'valeurs' => $values,
                ],
                'derniers_utilisateurs' => $derniersUtilisateurs,
                'dernieres_publications' => $dernieresPublications,
                'images' => MediaResource::collection($images)->resolve(),
            ],
        ]);
    }

    public function destroyImage(Media $media): JsonResponse
    {
        $this->publications->supprimerMedia($media);

        return response()->json(null, 204);
    }
}
