<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Services\FeedService;
use App\Services\TraductionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TraductionController extends Controller
{
    public function __construct(
        private readonly TraductionService $traductions,
        private readonly FeedService $feed,
    ) {}

    public function traduirePublication(Request $request, Publication $publication): JsonResponse
    {
        abort_unless($this->feed->peutVoir($request->user(), $publication), 404);
        abort_unless($this->traductions->estDisponible(), 503);

        $donnees = $request->validate([
            'cible' => ['required', Rule::in(TraductionService::LANGUES)],
        ]);

        return response()->json([
            'traduction' => $this->traductions->traduire(
                $publication->description,
                'auto',
                $donnees['cible'],
            ),
        ]);
    }
}
