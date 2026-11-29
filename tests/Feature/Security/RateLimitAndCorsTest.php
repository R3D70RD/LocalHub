<?php

namespace Tests\Feature\Security;

use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreeContexteGeo;
use Tests\TestCase;

class RateLimitAndCorsTest extends TestCase
{
    use CreeContexteGeo;
    use RefreshDatabase;

    public function test_cors_autorise_les_origines_de_developpement_et_refuse_les_autres(): void
    {
        $this->withHeaders(['Origin' => 'http://localhost:8080'])
            ->getJson('/api/v1/health')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:8080');

        $this->withHeaders(['Origin' => 'http://evil.example'])
            ->getJson('/api/v1/health')
            ->assertOk()
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_le_cookie_de_session_n_est_pas_securise_hors_production(): void
    {
        $this->assertFalse(config('session.secure'));
    }

    public function test_les_limites_des_routes_sensibles_sont_annoncees(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', '120');

        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        Sanctum::actingAs($alex);

        $this->postJson('/api/v1/messages', [
            'destinataire' => $sarah->id_utilisateur,
        ])->assertCreated()->assertHeader('X-RateLimit-Limit', '30');

        $publication = Publication::create([
            'id_utilisateur' => $sarah->id_utilisateur,
            'id_quartier' => $sarah->id_quartier,
            'id_ville' => $sarah->id_ville,
            'id_pays' => $sarah->ville->region->pays->id_pays,
            'titre' => 'Publication signalée',
            'description' => 'Contenu',
            'portee' => 'quartier',
            'statut' => 'active',
            'date_creation' => now(),
            'version' => 1,
        ]);

        $this->postJson('/api/v1/signalements', [
            'cible_type' => 'publication',
            'cible_id' => $publication->id_publication,
            'motif' => 'spam',
        ])->assertCreated()->assertHeader('X-RateLimit-Limit', '10');

        $this->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', '60');
    }

    public function test_l_inscription_est_limitee(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/inscription', [])->assertStatus(302);
        }

        $this->post('/inscription', [])->assertStatus(429);
    }

    public function test_l_obtention_d_un_jeton_est_limitee(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/v1/auth/token', [
                'courriel' => 'inconnu@localhub.test',
                'mot_de_passe' => 'mauvais',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/token', [
            'courriel' => 'inconnu@localhub.test',
            'mot_de_passe' => 'mauvais',
        ])->assertStatus(429);
    }
}
