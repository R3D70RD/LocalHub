<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Proxies de confiance
    |--------------------------------------------------------------------------
    |
    | Adresses IP (ou « * ») des reverse proxies dont les en-têtes
    | X-Forwarded-* peuvent être pris en compte. Laisser vide lorsque
    | l'application est exposée directement.
    |
    | Ce fichier est lu par le middleware `TrustProxies` de Laravel au moment
    | de la requête : il reste donc compatible avec `config:cache`.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
