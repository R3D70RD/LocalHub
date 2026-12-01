<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private const ENTETES = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
    ];

    public function test_les_entetes_de_securite_sont_presents_sur_le_web(): void
    {
        $this->withoutVite();

        $reponse = $this->get('/')->assertOk();

        foreach (self::ENTETES as $nom => $valeur) {
            $reponse->assertHeader($nom, $valeur);
        }

        // HSTS ne doit pas être annoncé hors production/HTTPS.
        $reponse->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_les_entetes_de_securite_sont_presents_sur_l_api(): void
    {
        $reponse = $this->getJson('/api/v1/health')->assertOk();

        foreach (self::ENTETES as $nom => $valeur) {
            $reponse->assertHeader($nom, $valeur);
        }
    }

    public function test_hsts_est_ajoute_en_production_sur_https(): void
    {
        $this->withoutVite();
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('https://localhost/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }
}
