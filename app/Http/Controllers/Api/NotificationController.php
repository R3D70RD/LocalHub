<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return NotificationResource::collection(
            $request->user()->notifications()->latest()->paginate(20)
        );
    }

    public function lire(Notification $notification, Request $request): NotificationResource
    {
        $this->authorize('view', $notification);
        $notification->marquerCommeLue();

        return new NotificationResource($notification);
    }

    public function toutLire(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['lu_at' => now()]);

        return response()->json(['statut' => 'ok']);
    }

    /**
     * Ouvre une notification : la marque lue et renvoie sa cible interne.
     */
    public function ouvrir(Notification $notification, Request $request): JsonResponse
    {
        $this->authorize('view', $notification);

        $notification->marquerCommeLue();

        return (new NotificationResource($notification))
            ->additional(['lien' => $notification->lienInterne()])
            ->response();
    }
}
