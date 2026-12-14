<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Écriture des fichiers téléversés sur le disque public.
 *
 * Si le disque n'est pas inscriptible (permissions, lien symbolique absent),
 * une exception explicite est levée au lieu de perdre silencieusement l'image.
 */
class StockageFichierService
{
    public function enregistrer(UploadedFile $fichier, string $dossier): string
    {
        $chemin = $fichier->store($dossier, 'public');

        if (! is_string($chemin) || $chemin === '') {
            throw new RuntimeException(
                "Impossible d'enregistrer le fichier dans le dossier [{$dossier}]."
            );
        }

        return $chemin;
    }

    public function supprimer(?string $chemin): void
    {
        if ($chemin === null || $chemin === '') {
            return;
        }

        Storage::disk('public')->delete($chemin);
    }
}
