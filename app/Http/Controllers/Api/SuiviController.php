<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Models\Suivi;
use App\Services\SuiviService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SuiviController extends Controller
{
    public function store(Request $request, Publication $publication, SuiviService $suivis): JsonResponse
    {
        $this->authorize('create', [Suivi::class, $publication]);

        $suivis->suivre($request->user(), 'publication', $publication->id_publication);

        return response()->json(['suivi' => true], 201);
    }

    public function destroy(Request $request, Publication $publication, SuiviService $suivis): JsonResponse
    {
        $this->authorize('delete', [Suivi::class, $publication]);

        $suivis->nePlusSuivre($request->user(), 'publication', $publication->id_publication);

        return response()->json(null, 204);
    }
}
