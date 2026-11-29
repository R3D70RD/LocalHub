<?php

/*
|--------------------------------------------------------------------------
| Compte administrateur de démonstration
|--------------------------------------------------------------------------
|
| Ces valeurs ne servent qu'au seeder de développement. Aucune valeur par
| défaut n'est fournie pour le courriel et le mot de passe : sans variables
| `ADMIN_*`, le seeder ne crée aucun administrateur.
|
*/

return [
    'email' => env('ADMIN_EMAIL'),
    'password' => env('ADMIN_PASSWORD'),
    'nom' => env('ADMIN_NOM', 'Admin'),
    'prenom' => env('ADMIN_PRENOM', 'LocalHub'),
    'ville' => env('ADMIN_VILLE', 'Montréal'),
];
