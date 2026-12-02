<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Concerns\LocaliseUtilisateur;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Crée (ou met à jour) le compte administrateur à partir des variables
 * ADMIN_EMAIL / ADMIN_PASSWORD. Idempotent : peut être relancé à chaque
 * démarrage sans dupliquer le compte.
 */
class AdminSeeder extends Seeder
{
    use LocaliseUtilisateur;

    public function run(): void
    {
        $adminEmail = config('admin.email');
        $adminPassword = config('admin.password');

        if (! filled($adminEmail) || ! filled($adminPassword)) {
            $this->command?->warn('ADMIN_EMAIL/ADMIN_PASSWORD non définis : aucun administrateur créé.');

            return;
        }

        $admin = User::updateOrCreate(
            ['courriel' => $adminEmail],
            [
                'nom' => config('admin.nom'),
                'prenom' => config('admin.prenom'),
                'mot_de_passe' => Hash::make($adminPassword),
                'role' => User::ROLE_MANAGER,
            ],
        );

        $this->localiser($admin, config('admin.ville'), 'Le Plateau-Mont-Royal');
    }
}
