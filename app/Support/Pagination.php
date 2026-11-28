<?php

namespace App\Support;

/**
 * Normalise la taille de page demandée par le client.
 *
 * Toute valeur hors de l'intervalle autorisé est ramenée dans les bornes afin
 * qu'une requête ne puisse pas demander un nombre de lignes arbitrairement
 * grand (protection contre les requêtes abusives).
 */
final class Pagination
{
    public const MIN = 1;

    public const MAX = 50;

    public const DEFAUT = 15;

    public static function parPage(int|string|null $valeur, int $defaut = self::DEFAUT): int
    {
        $valeur = (int) ($valeur ?? $defaut);

        return max(self::MIN, min(self::MAX, $valeur));
    }
}
