<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CommentaireResource;
use App\Models\Publication;
use App\Services\FeedService;
use App\Services\PublicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentaireController extends Controller
{
    public function __construct(private readonly FeedService $feed) {}

    public function store(Request $request, Publication $publication, PublicationService $publications): JsonResponse
    {
        abort_unless($this->feed->peutVoir($request->user(), $publication), 404);

        $donnees = $request->validate([
            'contenu' => ['required', 'string', 'max:2000'],
        ]);

        $commentaire = $publications->commenter(
            $publication,
            $request->user(),
            $donnees['contenu'],
        );

        $commentaire->load('utilisateur');

        return (new CommentaireResource($commentaire))
            ->response()
            ->setStatusCode(201);
    }
}
