<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Media;
use App\Models\Notification;
use App\Models\Publication;
use App\Models\User;
use App\Services\ConversationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreeContexteGeo;
use Tests\TestCase;

class ApiParityTest extends TestCase
{
    use CreeContexteGeo;
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Z2ZkAAAAASUVORK5CYII=';

    public function test_inscription_mobile_sans_recaptcha_retourne_un_jeton(): void
    {
        $geo = $this->creerContexteGeo();

        $reponse = $this->postJson('/api/v1/auth/register', [
            'nom' => 'Tremblay',
            'prenom' => 'Alex',
            'courriel' => 'alex.mobile@localhub.test',
            'id_ville' => $geo['montreal']->id_ville,
            'id_quartier' => $geo['plateau']->id_quartier,
            'mot_de_passe' => 'motdepasse',
            'mot_de_passe_confirmation' => 'motdepasse',
            'locale' => 'fr',
            'appareil' => 'Android',
        ]);

        $reponse->assertCreated()
            ->assertJsonPath('data.utilisateur.courriel', 'alex.mobile@localhub.test')
            ->assertJsonPath('data.token_type', 'Bearer');

        $this->assertNotEmpty($reponse->json('data.token'));
        $this->assertDatabaseHas('utilisateur', [
            'courriel' => 'alex.mobile@localhub.test',
            'id_ville' => $geo['montreal']->id_ville,
            'id_quartier' => $geo['plateau']->id_quartier,
        ]);
        $this->assertDatabaseHas('parametre_utilisateur', [
            'langue' => 'fr',
        ]);
    }

    public function test_inscription_mobile_refuse_un_quartier_d_une_autre_ville(): void
    {
        $geo = $this->creerContexteGeo();

        $this->postJson('/api/v1/auth/register', [
            'nom' => 'Tremblay',
            'prenom' => 'Alex',
            'courriel' => 'alex.mobile@localhub.test',
            'id_ville' => $geo['laval']->id_ville,
            'id_quartier' => $geo['verdun']->id_quartier,
            'mot_de_passe' => 'motdepasse',
            'mot_de_passe_confirmation' => 'motdepasse',
        ])->assertUnprocessable()->assertJsonValidationErrors('id_quartier');

        $this->assertDatabaseMissing('utilisateur', ['courriel' => 'alex.mobile@localhub.test']);
    }

    public function test_alias_login_et_me_exposent_avatar_url(): void
    {
        $geo = $this->creerContexteGeo();
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);
        $alex->update(['avatar_path' => 'avatars/alex.jpg']);

        $reponse = $this->postJson('/api/v1/auth/login', [
            'courriel' => $alex->courriel,
            'mot_de_passe' => 'password',
        ])->assertOk();

        $token = $reponse->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.id', $alex->id_utilisateur)
            ->assertJsonPath('data.avatar_url', fn ($url) => is_string($url) && str_contains($url, '/storage/avatars/alex.jpg'));
    }

    public function test_villes_et_categories_sont_publiques(): void
    {
        $geo = $this->creerContexteGeo();
        Category::create(['nom' => 'Outils', 'slug' => 'outils']);

        $reponse = $this->getJson('/api/v1/villes')->assertOk();

        $montreal = collect($reponse->json('data'))
            ->firstWhere('id', $geo['montreal']->id_ville);

        $this->assertNotNull($montreal);
        $this->assertCount(2, $montreal['quartiers']);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'outils');
    }

    public function test_compte_peut_etre_consulte_et_modifie(): void
    {
        Storage::fake('public');
        $geo = $this->creerContexteGeo();
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        Sanctum::actingAs($alex);

        $png = base64_decode(self::PNG);

        $this->post('/api/v1/compte/profil', [
            'bio' => 'Amateur de jardinage.',
            'avatar' => UploadedFile::fake()->createWithContent('avatar.png', $png),
            'locale' => 'en',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.bio', 'Amateur de jardinage.')
            ->assertJsonPath('data.locale', 'en');

        $alex->refresh();
        $this->assertStringStartsWith('avatars/', $alex->avatar_path);
        $this->assertCount(1, Storage::disk('public')->allFiles('avatars'));

        $this->getJson('/api/v1/compte')
            ->assertOk()
            ->assertJsonPath('data.utilisateur.bio', 'Amateur de jardinage.')
            ->assertJsonPath('data.bloques', []);

        $this->putJson('/api/v1/compte/localisation', [
            'id_ville' => $geo['laval']->id_ville,
            'id_quartier' => null,
        ])->assertOk()->assertJsonPath('data.id_ville', $geo['laval']->id_ville);

        $this->putJson('/api/v1/compte/mot-de-passe', [
            'current_password' => 'password',
            'password' => 'nouveaumotdepasse',
            'password_confirmation' => 'nouveaumotdepasse',
        ])->assertOk();

        $this->assertTrue(Hash::check('nouveaumotdepasse', $alex->fresh()->mot_de_passe));

        $this->deleteJson('/api/v1/compte', [
            'password' => 'nouveaumotdepasse',
        ])->assertNoContent();

        $this->assertDatabaseMissing('utilisateur', ['id_utilisateur' => $alex->id_utilisateur]);
    }

    public function test_profil_public_annuaire_et_blocages(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $this->publication($sarah, 'Publication de quartier', 'quartier');

        Sanctum::actingAs($alex);

        $this->getJson('/api/v1/utilisateurs/'.$sarah->id_utilisateur)
            ->assertOk()
            ->assertJsonPath('data.utilisateur.id', $sarah->id_utilisateur)
            ->assertJsonPath('data.publications.data.0.titre', 'Publication de quartier');

        $this->getJson('/api/v1/utilisateurs?q=Gag')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $sarah->id_utilisateur);

        $this->postJson('/api/v1/utilisateurs/'.$sarah->id_utilisateur.'/bloquer')
            ->assertNoContent();

        $this->getJson('/api/v1/blocages')
            ->assertOk()
            ->assertJsonPath('data.0.id', $sarah->id_utilisateur);

        $this->getJson('/api/v1/utilisateurs/'.$sarah->id_utilisateur)
            ->assertNotFound();
    }

    public function test_recherche_et_traduction_api(): void
    {
        config(['traduction.driver' => 'factice']);

        $geo = $this->creerContexteGeo();
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);
        $publication = $this->publication($alex, 'Perceuse sans fil', 'pays');

        Sanctum::actingAs($alex);

        $this->getJson('/api/v1/recherche/publications?q=Perceuse')
            ->assertOk()
            ->assertJsonPath('data.0.id', $publication->id_publication)
            ->assertJsonPath('data.0.label', 'Perceuse sans fil');

        $this->postJson('/api/v1/publications/'.$publication->id_publication.'/traduire', [
            'cible' => 'en',
        ])->assertOk()->assertJsonPath('traduction', '[EN] Contenu');
    }

    public function test_notification_ouverte_et_message_supprime(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $publication = $this->publication($sarah, 'Publication suivie', 'quartier');

        $notification = Notification::create([
            'type' => 'publication.commentaire',
            'notifiable_type' => $alex->getMorphClass(),
            'notifiable_id' => $alex->id_utilisateur,
            'data' => [
                'titre' => 'Publication suivie',
                'lien' => route('publications.show', $publication),
            ],
        ]);

        $service = app(ConversationService::class);
        $conversation = $service->demarrer($alex, $sarah);
        $message = $service->envoyer($conversation, $alex, 'Bonjour Sarah');

        Sanctum::actingAs($alex);

        $this->getJson('/api/v1/notifications/'.$notification->id_notification.'/open')
            ->assertOk()
            ->assertJsonPath('lien', route('publications.show', $publication));

        $this->assertNotNull($notification->fresh()->lu_at);

        $this->deleteJson('/api/v1/messages/'.$conversation->id_conversation.'/messages/'.$message->id_message)
            ->assertNoContent();

        $this->assertSoftDeleted('message', ['id_message' => $message->id_message]);

        Sanctum::actingAs($sarah);

        $this->deleteJson('/api/v1/messages/'.$conversation->id_conversation.'/messages/'.$message->id_message)
            ->assertForbidden();
    }

    public function test_admin_api_est_reservee_au_gestionnaire(): void
    {
        Storage::fake('public');
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);
        $gestionnaire = User::factory()->create(['role' => User::ROLE_MANAGER]);

        $publication = $this->publication($sarah, 'Avec image', 'quartier');
        $media = $publication->medias()->create([
            'chemin' => 'publications/demo.jpg',
            'type' => 'image',
            'ordre' => 1,
        ]);
        Storage::disk('public')->put('publications/demo.jpg', 'fake-image');

        Sanctum::actingAs($alex);

        $this->getJson('/api/v1/administration')->assertForbidden();

        Sanctum::actingAs($gestionnaire);

        $this->getJson('/api/v1/administration')
            ->assertOk()
            ->assertJsonPath('data.stats.images', 1);

        $this->deleteJson('/api/v1/administration/images/'.$media->id_media)
            ->assertNoContent();

        $this->assertDatabaseMissing('media', ['id_media' => $media->id_media]);
        Storage::disk('public')->assertMissing('publications/demo.jpg');
    }

    public function test_le_fil_unifie_expose_les_medias_de_publication(): void
    {
        Storage::fake('public');
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $publication = $this->publication($sarah, 'Publication publique', 'pays');
        $publication->medias()->create([
            'chemin' => 'publications/demo.jpg',
            'type' => 'image',
            'ordre' => 1,
        ]);

        $this->getJson('/api/v1/fil')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'publication')
            ->assertJsonPath('data.0.medias.0.url', fn ($url) => is_string($url) && str_contains($url, '/storage/publications/demo.jpg'))
            ->assertJsonPath('data.0.image_url', fn ($url) => is_string($url) && str_contains($url, '/storage/publications/demo.jpg'));
    }

    public function test_une_publication_web_stocke_les_images(): void
    {
        Storage::fake('public');
        $geo = $this->creerContexteGeo();
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);
        $png = base64_decode(self::PNG);

        $this->actingAs($alex)
            ->post(route('publications.store'), [
                'titre' => 'Publication avec photo',
                'description' => 'Contenu avec image.',
                'portee' => 'quartier',
                'images' => [
                    UploadedFile::fake()->createWithContent('photo.png', $png),
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('media', 1);
        $media = Media::query()->firstOrFail();
        $this->assertStringStartsWith('publications/', $media->chemin);
        Storage::disk('public')->assertExists($media->chemin);
    }

    private function publication(User $auteur, string $titre, string $portee): Publication
    {
        return Publication::create([
            'id_utilisateur' => $auteur->id_utilisateur,
            'id_quartier' => $auteur->id_quartier,
            'id_ville' => $auteur->id_ville,
            'id_pays' => $auteur->ville->region->pays->id_pays,
            'titre' => $titre,
            'description' => 'Contenu',
            'portee' => $portee,
            'statut' => 'active',
            'date_creation' => now(),
            'version' => 1,
        ]);
    }
}
