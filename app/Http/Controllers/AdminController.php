<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\Pret;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    public function index(): View
    {
        $stats = [
            'users' => User::count(),
            'publications' => Publication::count(),
            'prets' => Pret::count(),
            'images' => Media::query()->where('type', 'image')->count(),
        ];

        // Agrégation en PHP : portable PostgreSQL et SQLite (tests).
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
            ->get();

        $dernieresPublications = Publication::query()
            ->with('utilisateur:id_utilisateur,nom')
            ->latest('date_creation')
            ->limit(10)
            ->get();

        $images = Media::query()
            ->where('type', 'image')
            ->with('cible')
            ->latest()
            ->limit(50)
            ->get();

        return view('admin.show', [
            'stats' => $stats,
            'chartLabels' => $labels,
            'chartValues' => $values,
            'derniersUtilisateurs' => $derniersUtilisateurs,
            'dernieresPublications' => $dernieresPublications,
            'images' => $images,
        ]);
    }

    public function destroyImage(Media $media): RedirectResponse
    {
        Storage::disk('public')->delete($media->chemin);
        $media->delete();

        return back()->with('status', 'Image supprimée.');
    }
}
