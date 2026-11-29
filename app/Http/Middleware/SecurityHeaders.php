<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ajoute les en-têtes de sécurité de base à toutes les réponses.
 *
 * Une politique de contenu (CSP) stricte n'est volontairement pas posée ici :
 * elle nécessite des nonces/hashes pour les assets Blade et Vite et fera
 * l'objet d'une étape dédiée.
 */
class SecurityHeaders
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $entetes = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];

        foreach ($entetes as $nom => $valeur) {
            if (! $response->headers->has($nom)) {
                $response->headers->set($nom, $valeur);
            }
        }

        if ($this->hstsActif($request)) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains',
            );
        }

        return $response;
    }

    /**
     * HSTS n'a de sens qu'en production et sur une requête HTTPS.
     */
    private function hstsActif(Request $request): bool
    {
        return app()->isProduction() && $request->isSecure();
    }
}
