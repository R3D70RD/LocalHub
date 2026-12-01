<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

/**
 * Recherche plein texte partagée.
 *
 * Sur MySQL, s'appuie sur les index FULLTEXT (`MATCH … AGAINST`). Sous SQLite
 * (tests), replie sur `LIKE` afin de rester portable. La recherche ne porte
 * que sur le texte de l'auteur : titre et description.
 */
class RechercheService
{
    /**
     * Longueur maximale acceptée pour un terme de recherche. Une valeur plus
     * longue est tronquée afin de borner le travail demandé à la base.
     */
    public const LONGUEUR_MAX = 50;

    /**
     * @param  array<int, string>  $colonnes
     */
    public function appliquer(Builder $requete, ?string $terme, array $colonnes = ['titre', 'description']): Builder
    {
        $terme = $this->normaliserTerme($terme);

        if ($terme === '') {
            return $requete;
        }

        if ($requete->getConnection()->getDriverName() === 'mysql') {
            $liste = implode(', ', array_map(fn (string $colonne) => "`{$colonne}`", $colonnes));

            return $requete->whereRaw(
                "MATCH({$liste}) AGAINST (? IN NATURAL LANGUAGE MODE)",
                [$terme],
            );
        }

        // Sous SQLite, `LIKE` interprète `%` et `_` comme des jokers. On les
        // retire pour qu'une saisie comme « %% » ne corresponde pas à tout.
        $terme = str_replace(['%', '_'], '', $terme);

        if ($terme === '') {
            return $requete->whereRaw('1 = 0');
        }

        $motif = '%'.$terme.'%';

        return $requete->where(function (Builder $q) use ($colonnes, $motif) {
            foreach ($colonnes as $colonne) {
                $q->orWhere($colonne, 'like', $motif);
            }
        });
    }

    public function normaliserTerme(?string $terme): string
    {
        return mb_substr(trim((string) $terme), 0, self::LONGUEUR_MAX);
    }
}
