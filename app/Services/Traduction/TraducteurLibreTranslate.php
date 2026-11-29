<?php

namespace App\Services\Traduction;

use Illuminate\Support\Facades\Http;

/**
 * Driver HTTP compatible avec une instance LibreTranslate auto-hébergée.
 *
 * Aucune clé n'est obligatoire sur une instance locale ; une clé peut être
 * fournie pour les instances protégées.
 */
class TraducteurLibreTranslate implements Traducteur
{
    /**
     * @param  array<int, string>  $allowedHosts
     */
    public function __construct(
        private readonly ?string $url,
        private readonly ?string $apiKey = null,
        private readonly array $allowedHosts = [],
    ) {}

    public function estDisponible(): bool
    {
        return filled($this->url) && $this->urlAutorisee();
    }

    public function traduire(string $texte, string $source, string $cible): string
    {
        if (! $this->estDisponible()) {
            return $texte;
        }

        $reponse = Http::timeout(10)
            ->acceptJson()
            ->withoutRedirecting()
            ->post(rtrim((string) $this->url, '/').'/translate', array_filter([
                'q' => $texte,
                'source' => $source,
                'target' => $cible,
                'format' => 'text',
                'api_key' => $this->apiKey,
            ], fn ($valeur) => $valeur !== null && $valeur !== ''));

        $reponse->throw();

        return (string) ($reponse->json('translatedText') ?? $texte);
    }

    /**
     * N'accepte qu'une URL HTTP(S) dont l'hôte figure dans la liste blanche
     * (ou n'importe quel hôte configuré si aucune liste n'est fournie).
     * Empêche les schémas locaux et les redirections vers des services
     * internes (SSRF).
     */
    private function urlAutorisee(): bool
    {
        $parties = parse_url((string) $this->url);

        if ($parties === false || empty($parties['host'])) {
            return false;
        }

        if (! in_array($parties['scheme'] ?? '', ['http', 'https'], true)) {
            return false;
        }

        if ($this->allowedHosts === []) {
            return true;
        }

        return in_array($parties['host'], $this->allowedHosts, true);
    }
}
