<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Services\FeedService;
use App\Services\RechercheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RechercheController extends Controller
{
    public function __construct(
        private readonly FeedService $feed,
        private readonly RechercheService $recherche,
    ) {}

    /**
     * Autocomplétion des publications, même contrat que la recherche Web.
     */
    public function publications(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        $lecteur = Auth::guard('sanctum')->user();

        $requete = Publication::query()
            ->whereNotNull('date_creation')
            ->where('statut', 'active');

        $this->recherche->appliquer($requete, $data['q'], ['titre']);
        $requete->orderBy('titre')->limit(8);
        $this->feed->appliquerPortee($requete, $lecteur, 'pays');

        $publications = $requete->get(['id_publication', 'titre']);

        return response()->json([
            'data' => $publications->map(fn (Publication $publication) => [
                'id' => $publication->id_publication,
                'label' => $publication->titre,
                'titre' => $publication->titre,
                'url' => route('publications.show', $publication),
            ])->values(),
        ]);
    }
}
