<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use App\Models\User;
use App\Services\BlocageService;
use App\Services\FeedService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class UtilisateurController extends Controller
{
    public function show(
        Request $request,
        User $utilisateur,
        FeedService $feed,
        BlocageService $blocages,
    ): View {
        $lecteur = $request->user();

        // Un blocage mutuel rend le profil invisible, comme le reste du contenu.
        if ($lecteur !== null
            && (int) $lecteur->id_utilisateur !== (int) $utilisateur->id_utilisateur
            && $blocages->estBloqueEntre($lecteur, $utilisateur)) {
            abort(404);
        }

        $requete = Publication::query()
            ->with(['utilisateur', 'category', 'medias'])
            ->where('id_utilisateur', $utilisateur->id_utilisateur)
            ->where('statut', 'active');

        // Applique la même règle de portée que le fil : le lecteur ne voit que
        // ce que son quartier/ville/pays lui autorise.
        $feed->appliquerPortee($requete, $lecteur, 'pays');

        return view('utilisateurs.show', [
            'utilisateur' => $utilisateur,
            'publications' => $requete->latest('date_creation')->paginate(10),
        ]);
    }
}
