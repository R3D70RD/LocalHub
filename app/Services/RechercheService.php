<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

/**
 * Recherche plein texte partagée.
 *
 * Sous PostgreSQL, utilise `ILIKE` (insensible à la casse comme le collation
 * MySQL historique). Sur MySQL, s'appuie sur les index FULLTEXT
 * (`MATCH … AGAINST`) quand ils existent. Sous SQLite (tests) et sur les
 * anciens MySQL/MariaDB qui ne supportent pas FULLTEXT, replie sur `LIKE`
 * afin de rester portable. La recherche ne porte que sur le texte de
 * l'auteur : titre et description.
 */
class RechercheService
{
    /**
     * Longueur maximale acceptée pour un terme de recherche. Une valeur plus
     * longue est tronquée afin de borner le travail demandé à la base.
     */
    public const LONGUEUR_MAX = 50;

    /**
     * Cache par table du résultat de la détection FULLTEXT.
     *
     * @var array<string, bool>
     */
    private static array $fulltextDisponible = [];

    /**
     * @param  array<int, string>  $colonnes
     */
    public function appliquer(Builder $requete, ?string $terme, array $colonnes = ['titre', 'description']): Builder
    {
        $terme = $this->normaliserTerme($terme);

        if ($terme === '') {
            return $requete;
        }

        if ($this->possedeIndexFulltext($requete)) {
            $liste = implode(', ', array_map(fn (string $colonne) => "`{$colonne}`", $colonnes));

            return $requete->whereRaw(
                "MATCH({$liste}) AGAINST (? IN NATURAL LANGUAGE MODE)",
                [$terme],
            );
        }

        // Repli portable (PostgreSQL, SQLite ou ancien MySQL/MariaDB sans
        // FULLTEXT). PostgreSQL est sensible à la casse avec `LIKE` : on
        // utilise `ILIKE` pour conserver le comportement attendu. `LIKE`
        // interprète `%` et `_` comme des jokers : on les retire pour
        // qu'une saisie comme « %% » ne corresponde pas à tout.
        $terme = str_replace(['%', '_'], '', $terme);

        if ($terme === '') {
            return $requete->whereRaw('1 = 0');
        }

        $motif = '%'.$terme.'%';
        $operateur = $requete->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        return $requete->where(function (Builder $q) use ($colonnes, $motif, $operateur) {
            foreach ($colonnes as $colonne) {
                $q->orWhere($colonne, $operateur, $motif);
            }
        });
    }

    /**
     * Vérifie une seule fois par table si un index FULLTEXT est disponible.
     */
    private function possedeIndexFulltext(Builder $requete): bool
    {
        $connection = $requete->getConnection();

        if ($connection->getDriverName() !== 'mysql') {
            return false;
        }

        $table = $requete->getModel()->getTable();

        if (array_key_exists($table, self::$fulltextDisponible)) {
            return self::$fulltextDisponible[$table];
        }

        try {
            $resultat = $connection->selectOne(
                "SELECT COUNT(*) AS total
                   FROM information_schema.STATISTICS
                  WHERE TABLE_SCHEMA = DATABASE()
                    AND TABLE_NAME = ?
                    AND INDEX_TYPE = 'FULLTEXT'",
                [$table],
            );
        } catch (\Throwable) {
            return self::$fulltextDisponible[$table] = false;
        }

        return self::$fulltextDisponible[$table] = (int) ($resultat->total ?? 0) > 0;
    }

    public function normaliserTerme(?string $terme): string
    {
        return mb_substr(trim((string) $terme), 0, self::LONGUEUR_MAX);
    }
}
