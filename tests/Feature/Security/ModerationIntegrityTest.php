<?php

namespace Tests\Feature\Security;

use App\Models\Annonce;
use App\Models\DemandeAide;
use App\Models\Evenement;
use App\Models\Outil;
use App\Models\Publication;
use App\Models\Rencontre;
use App\Models\Signalement;
use App\Models\User;
use App\Services\SignalementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreeContexteGeo;
use Tests\TestCase;

class ModerationIntegrityTest extends TestCase
{
    use CreeContexteGeo;
    use RefreshDatabase;

    public function test_un_contenu_masque_par_la_moderation_devient_inaccessible_par_id(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);
        $admin = User::factory()->create(['role' => User::ROLE_MANAGER]);

        $publication = $this->creerPublication($sarah, 'active');

        $signalement = Signalement::create([
            'id_utilisateur' => $alex->id_utilisateur,
            'cible_type' => 'publication',
            'cible_id' => $publication->id_publication,
            'motif' => 'spam',
            'statut' => 'en_attente',
        ]);

        app(SignalementService::class)->traiter($signalement, $admin, 'masquer', null);

        $this->assertSame('inactif', $publication->fresh()->statut);

        Sanctum::actingAs($alex);
        $this->getJson('/api/v1/publications/'.$publication->id_publication)->assertNotFound();

        $this->actingAs($alex)->get('/publications/'.$publication->id_publication)->assertNotFound();
    }

    public function test_les_statuts_caches_sont_inaccessibles_et_les_statuts_visibles_le_restent(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $outilMasque = $this->creerOutil($sarah, 'inactif');
        $annonceMasquee = $this->creerAnnonce($sarah, 'inactif');
        $demandeFermee = $this->creerDemande($sarah, 'fermee');
        $evenementAnnule = $this->creerEvenement($sarah, 'annule');
        $rencontreAnnulee = $this->creerRencontre($sarah, 'annulee');

        $demandePourvue = $this->creerDemande($sarah, 'pourvue');
        $rencontreComplete = $this->creerRencontre($sarah, 'complete');

        Sanctum::actingAs($alex);

        $this->getJson('/api/v1/outils/'.$outilMasque->id_outil)->assertNotFound();
        $this->getJson('/api/v1/annonces/'.$annonceMasquee->id_annonce)->assertNotFound();
        $this->getJson('/api/v1/demandes-aide/'.$demandeFermee->id_demande_aide)->assertNotFound();
        $this->getJson('/api/v1/evenements/'.$evenementAnnule->id_evenement)->assertNotFound();
        $this->getJson('/api/v1/rencontres/'.$rencontreAnnulee->id_rencontre)->assertNotFound();

        $this->getJson('/api/v1/demandes-aide/'.$demandePourvue->id_demande_aide)->assertOk();
        $this->getJson('/api/v1/rencontres/'.$rencontreComplete->id_rencontre)->assertOk();
    }

    public function test_un_outil_masque_n_est_pas_accessible_sur_le_web(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $outil = $this->creerOutil($sarah, 'inactif');

        $this->actingAs($alex)->get('/outils/'.$outil->id_outil)->assertNotFound();
    }

    public function test_un_proprietaire_ne_peut_pas_reactiver_un_contenu_masque(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);

        $publication = $this->creerPublication($sarah, 'inactif');

        Sanctum::actingAs($sarah);

        $this->putJson('/api/v1/publications/'.$publication->id_publication, [
            'titre' => 'Tentative de réactivation',
            'description' => 'Contenu',
            'statut' => 'active',
        ])->assertOk();

        $this->assertSame('inactif', $publication->fresh()->statut);
    }

    public function test_un_proprietaire_ne_peut_pas_forcer_un_statut_a_la_creation(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);

        Sanctum::actingAs($sarah);

        $this->postJson('/api/v1/publications', [
            'titre' => 'Publication forcée',
            'description' => 'Contenu',
            'statut' => 'inactif',
        ])->assertCreated();

        $this->assertDatabaseHas('publication', [
            'titre' => 'Publication forcée',
            'statut' => 'active',
        ]);
    }

    private function creerPublication(User $auteur, string $statut): Publication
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

    private function creerOutil(User $auteur, string $statut): Outil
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
            'statut' => $statut,
            'version' => 1,
        ]);
    }

    private function creerAnnonce(User $auteur, string $statut): Annonce
    {
        return Annonce::create([
            'id_utilisateur' => $auteur->id_utilisateur,
            'id_quartier' => $auteur->id_quartier,
            'id_ville' => $auteur->id_ville,
            'id_pays' => $auteur->ville->region->pays->id_pays,
            'titre' => 'Annonce de test',
            'description' => 'Contenu',
            'portee' => 'quartier',
            'type_annonce' => 'vente',
            'statut' => $statut,
        ]);
    }

    private function creerDemande(User $auteur, string $statut): DemandeAide
    {
        return DemandeAide::create([
            'id_utilisateur' => $auteur->id_utilisateur,
            'id_quartier' => $auteur->id_quartier,
            'id_ville' => $auteur->id_ville,
            'id_pays' => $auteur->ville->region->pays->id_pays,
            'titre' => 'Demande de test',
            'description' => 'Contenu',
            'portee' => 'quartier',
            'statut' => $statut,
        ]);
    }

    private function creerEvenement(User $auteur, string $statut): Evenement
    {
        return Evenement::create([
            'id_utilisateur' => $auteur->id_utilisateur,
            'id_quartier' => $auteur->id_quartier,
            'id_ville' => $auteur->id_ville,
            'id_pays' => $auteur->ville->region->pays->id_pays,
            'titre' => 'Événement de test',
            'description' => 'Contenu',
            'portee' => 'quartier',
            'date_debut' => now()->addDay(),
            'timezone_id' => 'America/Toronto',
            'statut' => $statut,
        ]);
    }

    private function creerRencontre(User $auteur, string $statut): Rencontre
    {
        return Rencontre::create([
            'id_utilisateur' => $auteur->id_utilisateur,
            'id_quartier' => $auteur->id_quartier,
            'id_ville' => $auteur->id_ville,
            'id_pays' => $auteur->ville->region->pays->id_pays,
            'titre' => 'Rencontre de test',
            'description' => 'Contenu',
            'portee' => 'quartier',
            'date_heure' => now()->addDay(),
            'interets' => ['lecture'],
            'statut' => $statut,
        ]);
    }
}
