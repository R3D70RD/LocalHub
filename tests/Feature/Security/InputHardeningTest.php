<?php

namespace Tests\Feature\Security;

use App\Models\Outil;
use App\Models\Publication;
use App\Services\LoanService;
use App\Services\RechercheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreeContexteGeo;
use Tests\TestCase;

class InputHardeningTest extends TestCase
{
    use CreeContexteGeo;
    use RefreshDatabase;

    public function test_la_taille_de_page_des_prets_est_bornee(): void
    {
        [, $alex, $outil] = $this->contexte();

        app(LoanService::class)->demander($alex, $outil, $this->dates());

        Sanctum::actingAs($alex);

        $this->getJson('/api/v1/prets?par_page=100000')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 50);

        $this->getJson('/api/v1/prets?par_page=0')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1);
    }

    public function test_le_televersement_de_plus_de_six_images_est_refuse(): void
    {
        Storage::fake('public');

        $geo = $this->creerContexteGeo();
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        Sanctum::actingAs($alex);

        // PNG 1x1 réel : l'extension GD n'est pas disponible dans l'image PHP.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Z2ZkAAAAASUVORK5CYII=');

        $images = [];
        for ($i = 0; $i < 6; $i++) {
            $images[] = UploadedFile::fake()->createWithContent('image-'.$i.'.png', $png);
        }

        // 6 fichiers via `images` + 1 via le champ historique `image` : la
        // limite combinée de 6 doit rejeter la requête.
        $this->post('/api/v1/publications', [
            'titre' => 'Trop de photos',
            'description' => 'Sept fichiers au total.',
            'images' => $images,
            'image' => UploadedFile::fake()->createWithContent('unique.png', $png),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images');

        $this->assertDatabaseCount('publication', 0);
    }

    public function test_les_jokers_de_recherche_ne_correspondent_pas_a_tout(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $this->publication($sarah, 'Perceuse sans fil');
        $this->publication($sarah, 'Tondeuse à gazon');

        Sanctum::actingAs($alex);

        $this->getJson('/api/v1/publications?q=Perceuse')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // `%25` est décodé en `%` : sans échappement, `LIKE '%%%'` renverrait
        // toutes les publications.
        $this->getJson('/api/v1/publications?q=%25')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_le_terme_de_recherche_est_tronque_a_cinquante_caracteres(): void
    {
        $terme = app(RechercheService::class)->normaliserTerme(str_repeat('a', 120));

        $this->assertSame(RechercheService::LONGUEUR_MAX, mb_strlen($terme));
    }

    public function test_une_cle_d_idempotence_invalide_est_refusee(): void
    {
        [, $alex, $outil] = $this->contexte();
        $pret = app(LoanService::class)->demander($alex, $outil, $this->dates());

        Sanctum::actingAs($alex);

        $this->postJson('/api/v1/prets/'.$pret->id_pret.'/transition', [
            'action' => 'approuver',
            'version' => $pret->version,
        ], ['Idempotency-Key' => str_repeat('a', 300)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('Idempotency-Key');

        $this->assertSame('demande', $pret->fresh()->statut->value);
    }

    private function contexte(): array
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $outil = Outil::create([
            'id_proprietaire' => $sarah->id_utilisateur,
            'id_quartier' => $sarah->id_quartier,
            'id_ville' => $sarah->id_ville,
            'id_pays' => $geo['pays']->id_pays,
            'titre' => 'Perceuse',
            'description' => 'Perceuse sans fil',
            'portee' => 'quartier',
            'etat' => 'bon',
            'disponible' => true,
            'statut' => 'actif',
            'version' => 1,
        ]);

        return [$sarah, $alex, $outil];
    }

    private function dates(): array
    {
        return [
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(3)->toDateString(),
        ];
    }

    private function publication($auteur, string $titre): Publication
    {
        return Publication::create([
            'id_utilisateur' => $auteur->id_utilisateur,
            'id_quartier' => $auteur->id_quartier,
            'id_ville' => $auteur->id_ville,
            'id_pays' => $auteur->ville->region->pays->id_pays,
            'titre' => $titre,
            'description' => 'Description',
            'portee' => 'quartier',
            'statut' => 'active',
            'date_creation' => now(),
            'version' => 1,
        ]);
    }
}
