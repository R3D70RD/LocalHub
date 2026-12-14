<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicationResource;
use App\Http\Resources\UtilisateurPublicResource;
use App\Models\Publication;
use App\Models\User;
use App\Services\BlocageService;
use App\Services\FeedService;
use App\Services\RechercheService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

class UtilisateurController extends Controller
{
    /**
     * Annuaire léger des voisins (pour démarrer une conversation ou ouvrir
     * un profil) lorsque l'utilisateur est connecté.
     */
    public function index(
        Request $request,
        BlocageService $blocages,
        RechercheService $recherche,
    ): AnonymousResourceCollection {
        $lecteur = $request->user();
        $parPage = min(max((int) $request->query('par_page', 20), 1), 50);

        $requete = User::query()
            ->with(['ville', 'quartier'])
            ->where('id_utilisateur', '!=', $lecteur->id_utilisateur);

        $recherche->appliquer($requete, $request->query('q'), ['nom', 'prenom']);
        $blocages->exclure($requete, $lecteur, 'id_utilisateur');

        return UtilisateurPublicResource::collection(
            $requete->orderBy('prenom')->orderBy('nom')->paginate($parPage)
        );
    }

    /**
     * Profil public d'un voisin et ses publications visibles par le lecteur.
     */
    public function show(
        Request $request,
        User $utilisateur,
        FeedService $feed,
        BlocageService $blocages,
    ) {
        $lecteur = Auth::guard('sanctum')->user() ?? $request->user();

        if ($lecteur !== null
            && (int) $lecteur->id_utilisateur !== (int) $utilisateur->id_utilisateur
            && $blocages->estBloqueEntre($lecteur, $utilisateur)) {
            abort(404);
        }

        $requete = Publication::query()
            ->with(['utilisateur', 'category', 'medias'])
            ->withCount(['commentaires', 'reactions'])
            ->where('id_utilisateur', $utilisateur->id_utilisateur)
            ->where('statut', 'active');

        $feed->appliquerPortee($requete, $lecteur, 'pays');

        $parPage = min(max((int) $request->query('par_page', 10), 1), 50);

        $utilisateur->load(['ville', 'quartier']);

        return response()->json([
            'data' => [
                'utilisateur' => (new UtilisateurPublicResource($utilisateur))->resolve(),
                'publications' => PublicationResource::collection(
                    $requete->latest('date_creation')->paginate($parPage)
                )->response()->getData(true),
            ],
        ]);
    }
}
