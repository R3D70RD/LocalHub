<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Données indispensables au fonctionnement du site en production :
 * pays, régions, villes, quartiers, catégories et compte administrateur.
 *
 * Ce seeder est idempotent et peut être exécuté à chaque démarrage.
 */
class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            GeoSeeder::class,
            CategorySeeder::class,
            AdminSeeder::class,
        ]);
    }
}
