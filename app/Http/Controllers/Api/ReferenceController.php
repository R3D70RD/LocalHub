<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ville;
use Illuminate\Http\JsonResponse;

class ReferenceController extends Controller
{
    /**
     * Villes actives et leurs quartiers actifs (inscription, filtres, formulaires).
     */
    public function villes(): JsonResponse
    {
        $villes = Ville::query()
            ->with([
                'region:id_region,id_pays,code,nom_fr,nom_en',
                'quartiers' => fn ($query) => $query->where('actif', true)->orderBy('nom_fr'),
            ])
            ->where('actif', true)
            ->orderBy('nom_fr')
            ->get();

        return response()->json([
            'data' => $villes->map(fn (Ville $ville) => [
                'id' => $ville->id_ville,
                'nom_fr' => $ville->nom_fr,
                'nom_en' => $ville->nom_en,
                'prefixe_postal' => $ville->prefixe_postal,
                'latitude' => $ville->latitude,
                'longitude' => $ville->longitude,
                'region' => $ville->region ? [
                    'id' => $ville->region->id_region,
                    'id_pays' => $ville->region->id_pays,
                    'code' => $ville->region->code,
                    'nom_fr' => $ville->region->nom_fr,
                    'nom_en' => $ville->region->nom_en,
                ] : null,
                'quartiers' => $ville->quartiers->map(fn ($quartier) => [
                    'id' => $quartier->id_quartier,
                    'nom_fr' => $quartier->nom_fr,
                    'nom_en' => $quartier->nom_en,
                    'centroid_lat' => $quartier->centroid_lat,
                    'centroid_lng' => $quartier->centroid_lng,
                    'geohash' => $quartier->geohash,
                ])->values(),
            ])->values(),
        ]);
    }

    /**
     * Catégories actives utilisées par les publications, outils et annonces.
     */
    public function categories(): JsonResponse
    {
        $categories = Category::query()
            ->where('actif', true)
            ->orderBy('nom')
            ->get(['id_categorie', 'nom', 'slug', 'description']);

        return response()->json([
            'data' => $categories->map(fn (Category $categorie) => [
                'id' => $categorie->id_categorie,
                'nom' => $categorie->nom,
                'slug' => $categorie->slug,
                'description' => $categorie->description,
            ])->values(),
        ]);
    }
}
