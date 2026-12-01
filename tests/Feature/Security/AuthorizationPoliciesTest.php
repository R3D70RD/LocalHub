<?php

namespace Tests\Feature\Security;

use App\Exceptions\ActionNonAutoriseeException;
use App\Models\Outil;
use App\Models\Pret;
use App\Models\Publication;
use App\Models\Signalement;
use App\Models\User;
use App\Services\ConversationService;
use App\Services\LoanService;
use App\Services\NotificationService;
use App\Services\SignalementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreeContexteGeo;
use Tests\TestCase;

class AuthorizationPoliciesTest extends TestCase
{
    use CreeContexteGeo;
    use RefreshDatabase;

    public function test_seul_un_administrateur_accede_a_la_moderation(): void
    {
        $administrateur = User::factory()->create(['role' => User::ROLE_MANAGER]);
        // Ancien rôle conservé en base : il ne doit plus donner aucun accès.
        $ancienModerateur = User::factory()->create(['role' => 'moderateur']);
        $membre = User::factory()->create(['role' => User::ROLE_MEMBER]);

        $this->actingAs($administrateur)->get(route('moderation.index'))->assertOk();
        $this->actingAs($ancienModerateur)->get(route('moderation.index'))->assertForbidden();
        $this->actingAs($membre)->get(route('moderation.index'))->assertForbidden();

        Sanctum::actingAs($ancienModerateur);
        $this->getJson('/api/v1/moderation')->assertForbidden();

        Sanctum::actingAs($administrateur);
        $this->getJson('/api/v1/moderation')->assertOk();
    }

    public function test_un_signalement_ne_peut_pas_etre_traite_deux_fois(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $administrateur = User::factory()->create(['role' => User::ROLE_MANAGER]);

        $publication = $this->creerPublication($sarah);
        $signalement = $this->creerSignalement($sarah, $publication);

        $this->actingAs($administrateur)
            ->post(route('moderation.traiter', $signalement), ['action' => 'rejeter'])
            ->assertRedirect();

        $this->assertSame('rejete', $signalement->fresh()->statut);

        $this->actingAs($administrateur)
            ->post(route('moderation.traiter', $signalement), ['action' => 'rejeter'])
            ->assertSessionHasErrors('signalement');
    }

    public function test_le_service_de_moderation_refuse_un_non_administrateur(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $membre = User::factory()->create(['role' => User::ROLE_MEMBER]);

        $publication = $this->creerPublication($sarah);
        $signalement = $this->creerSignalement($sarah, $publication);

        $this->expectException(ActionNonAutoriseeException::class);

        app(SignalementService::class)->traiter($signalement, $membre, 'rejeter', null);
    }

    public function test_un_non_participant_ne_peut_pas_voir_un_pret(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);
        $emma = $this->utilisateurGeo('Bouchard', $geo['montreal'], $geo['verdun']);
        $administrateur = User::factory()->create(['role' => User::ROLE_MANAGER]);

        $outil = $this->creerOutil($sarah);
        $pret = app(LoanService::class)->demander($alex, $outil, $this->dates());

        Sanctum::actingAs($emma);
        $this->getJson('/api/v1/prets/'.$pret->id_pret)->assertForbidden();

        Sanctum::actingAs($alex);
        $this->getJson('/api/v1/prets/'.$pret->id_pret)->assertOk();

        Sanctum::actingAs($administrateur);
        $this->getJson('/api/v1/prets/'.$pret->id_pret)->assertOk();

        $this->actingAs($emma)->get('/prets/'.$pret->id_pret)->assertForbidden();
    }

    public function test_un_non_participant_ne_peut_pas_laisser_un_avis(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);
        $emma = $this->utilisateurGeo('Bouchard', $geo['montreal'], $geo['verdun']);

        $outil = $this->creerOutil($sarah);
        $pret = Pret::create([
            'id_outil' => $outil->id_outil,
            'id_emprunteur' => $alex->id_utilisateur,
            'id_proprietaire' => $sarah->id_utilisateur,
            'statut' => 'retourne',
            'date_debut' => now()->subDays(5)->toDateString(),
            'date_fin' => now()->subDays(2)->toDateString(),
            'date_demande' => now()->subDays(6),
            'version' => 1,
        ]);

        Sanctum::actingAs($emma);
        $this->postJson('/api/v1/prets/'.$pret->id_pret.'/avis', ['note' => 5])->assertForbidden();

        Sanctum::actingAs($alex);
        $this->postJson('/api/v1/prets/'.$pret->id_pret.'/avis', ['note' => 5])->assertCreated();
    }

    public function test_on_ne_peut_pas_suivre_une_publication_invisible(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $visible = $this->creerPublication($sarah, 'active');
        $invisible = $this->creerPublication($sarah, 'inactif');

        Sanctum::actingAs($alex);
        $this->postJson('/api/v1/publications/'.$invisible->id_publication.'/suivre')->assertForbidden();
        $this->postJson('/api/v1/publications/'.$visible->id_publication.'/suivre')->assertCreated();
    }

    public function test_on_ne_peut_pas_commenter_ou_reagir_sur_une_publication_invisible(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $invisible = $this->creerPublication($sarah, 'inactif');

        Sanctum::actingAs($alex);
        $this->postJson('/api/v1/publications/'.$invisible->id_publication.'/commentaires', [
            'contenu' => 'Bonjour',
        ])->assertNotFound();

        $this->postJson('/api/v1/publications/'.$invisible->id_publication.'/reactions', [
            'type' => 'j_aime',
        ])->assertNotFound();
    }

    public function test_un_non_membre_ne_peut_pas_ouvrir_une_conversation(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);
        $emma = $this->utilisateurGeo('Bouchard', $geo['montreal'], $geo['verdun']);

        $conversation = app(ConversationService::class)->demarrer($sarah, $alex);

        Sanctum::actingAs($emma);
        $this->getJson('/api/v1/messages/'.$conversation->id_conversation)->assertForbidden();
        $this->postJson('/api/v1/messages/'.$conversation->id_conversation, [
            'contenu' => 'Intrusion',
        ])->assertForbidden();
    }

    public function test_un_utilisateur_ne_peut_pas_lire_la_notification_d_un_autre_via_l_api(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $notification = app(NotificationService::class)->envoyer($alex, 'test', ['message' => 'Bonjour']);

        Sanctum::actingAs($sarah);
        $this->postJson('/api/v1/notifications/'.$notification->id_notification.'/read')->assertForbidden();

        Sanctum::actingAs($alex);
        $this->postJson('/api/v1/notifications/'.$notification->id_notification.'/read')->assertOk();
    }

    private function dates(): array
    {
        return [
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(3)->toDateString(),
        ];
    }

    private function creerPublication(User $auteur, string $statut = 'active'): Publication
    {
        return Publication::create([
            'id_utilisateur' => $auteur->id_utilisateur,
            'id_quartier' => $auteur->id_quartier,
            'id_ville' => $auteur->id_ville,
            'id_pays' => $auteur->ville->region->pays->id_pays,
            'titre' => 'Publication de test',
            'description' => 'Contenu',
            'portee' => 'quartier',
            'statut' => $statut,
            'date_creation' => now(),
            'version' => 1,
        ]);
    }

    private function creerOutil(User $auteur): Outil
    {
        return Outil::create([
            'id_proprietaire' => $auteur->id_utilisateur,
            'id_quartier' => $auteur->id_quartier,
            'id_ville' => $auteur->id_ville,
            'id_pays' => $auteur->ville->region->pays->id_pays,
            'titre' => 'Outil de test',
            'description' => 'Contenu',
            'portee' => 'quartier',
            'etat' => 'bon',
            'disponible' => true,
            'statut' => 'actif',
            'version' => 1,
        ]);
    }

    private function creerSignalement(User $reporter, Publication $publication): Signalement
    {
        return Signalement::create([
            'id_utilisateur' => $reporter->id_utilisateur,
            'cible_type' => 'publication',
            'cible_id' => $publication->id_publication,
            'motif' => 'spam',
            'statut' => 'en_attente',
        ]);
    }
}
