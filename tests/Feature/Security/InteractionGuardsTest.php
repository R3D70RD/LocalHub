<?php

namespace Tests\Feature\Security;

use App\Models\Annonce;
use App\Models\DemandeAide;
use App\Models\Evenement;
use App\Models\Outil;
use App\Models\Rencontre;
use App\Models\User;
use App\Services\BlocageService;
use App\Services\ConversationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreeContexteGeo;
use Tests\TestCase;

class InteractionGuardsTest extends TestCase
{
    use CreeContexteGeo;
    use RefreshDatabase;

    public function test_un_utilisateur_bloque_ne_peut_pas_demarrer_une_conversation(): void
    {
        [$sarah, $alex] = $this->duo();

        app(BlocageService::class)->bloquer($sarah, $alex);

        Sanctum::actingAs($alex);
        $this->postJson('/api/v1/messages', [
            'destinataire' => $sarah->id_utilisateur,
        ])->assertUnprocessable()->assertJsonValidationErrors('destinataire');

        // Le blocage est symétrique pour les interactions.
        Sanctum::actingAs($sarah);
        $this->postJson('/api/v1/messages', [
            'destinataire' => $alex->id_utilisateur,
        ])->assertUnprocessable()->assertJsonValidationErrors('destinataire');
    }

    public function test_une_conversation_existante_est_gelee_apres_un_blocage(): void
    {
        [$sarah, $alex] = $this->duo();

        $conversation = app(ConversationService::class)->demarrer($sarah, $alex);

        app(BlocageService::class)->bloquer($sarah, $alex);

        Sanctum::actingAs($alex);
        $this->postJson('/api/v1/messages/'.$conversation->id_conversation, [
            'contenu' => 'Bonjour',
        ])->assertUnprocessable()->assertJsonValidationErrors('contenu');

        Sanctum::actingAs($sarah);
        $this->postJson('/api/v1/messages/'.$conversation->id_conversation, [
            'contenu' => 'Bonjour',
        ])->assertUnprocessable()->assertJsonValidationErrors('contenu');
    }

    public function test_un_utilisateur_bloque_ne_peut_pas_demander_un_pret(): void
    {
        [$sarah, $alex] = $this->duo();
        $outil = $this->creerOutil($sarah);

        app(BlocageService::class)->bloquer($alex, $sarah);

        Sanctum::actingAs($alex);
        $this->postJson('/api/v1/outils/'.$outil->id_outil.'/prets', $this->dates())
            ->assertForbidden()
            ->assertJsonPath('code', 'pret_non_autorise');

        // Le Web renvoie une erreur de formulaire, pas une erreur serveur.
        $this->actingAs($alex)
            ->post('/outils/'.$outil->id_outil.'/prets', $this->dates())
            ->assertSessionHasErrors('pret');
    }

    public function test_on_ne_peut_pas_offrir_sur_sa_propre_publication(): void
    {
        [$sarah] = $this->duo();
        $annonce = $this->creerAnnonce($sarah);
        $demande = $this->creerDemande($sarah);

        Sanctum::actingAs($sarah);

        $this->postJson('/api/v1/annonces/'.$annonce->id_annonce.'/offres', [
            'message' => 'Je me propose.',
        ])->assertUnprocessable()->assertJsonValidationErrors('message');

        $this->postJson('/api/v1/demandes-aide/'.$demande->id_demande_aide.'/offres', [
            'description' => 'Je me propose.',
        ])->assertUnprocessable()->assertJsonValidationErrors('description');
    }

    public function test_un_utilisateur_bloque_ne_peut_pas_offrir_ni_message(): void
    {
        [$sarah, $alex] = $this->duo();
        $annonce = $this->creerAnnonce($sarah);
        $demande = $this->creerDemande($sarah);

        app(BlocageService::class)->bloquer($sarah, $alex);

        Sanctum::actingAs($alex);

        $this->postJson('/api/v1/annonces/'.$annonce->id_annonce.'/offres', [
            'message' => 'Je le prends.',
        ])->assertUnprocessable()->assertJsonValidationErrors('message');

        $this->postJson('/api/v1/annonces/'.$annonce->id_annonce.'/messages', [
            'contenu' => 'Toujours disponible ?',
        ])->assertUnprocessable()->assertJsonValidationErrors('contenu');

        $this->postJson('/api/v1/demandes-aide/'.$demande->id_demande_aide.'/offres', [
            'description' => 'Je peux aider.',
        ])->assertUnprocessable()->assertJsonValidationErrors('description');
    }

    public function test_on_ne_peut_pas_s_inscrire_a_un_evenement_indisponible(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);
        $emma = $this->utilisateurGeo('Bouchard', $geo['montreal'], $geo['verdun']);

        $annule = $this->creerEvenement($sarah, 'annule');
        $horsPortee = $this->creerEvenement($emma, 'actif');
        $valide = $this->creerEvenement($sarah, 'actif');

        Sanctum::actingAs($alex);

        $this->postJson('/api/v1/evenements/'.$annule->id_evenement.'/inscriptions')
            ->assertUnprocessable()->assertJsonValidationErrors('evenement');

        $this->postJson('/api/v1/evenements/'.$horsPortee->id_evenement.'/inscriptions')
            ->assertUnprocessable()->assertJsonValidationErrors('evenement');

        $this->postJson('/api/v1/evenements/'.$valide->id_evenement.'/inscriptions')
            ->assertCreated();
    }

    public function test_on_ne_peut_pas_rejoindre_une_rencontre_indisponible(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);
        $emma = $this->utilisateurGeo('Bouchard', $geo['montreal'], $geo['verdun']);

        $annulee = $this->creerRencontre($sarah, 'annulee');
        $horsPortee = $this->creerRencontre($emma, 'ouverte');
        $valide = $this->creerRencontre($sarah, 'ouverte');

        Sanctum::actingAs($alex);

        $this->postJson('/api/v1/rencontres/'.$annulee->id_rencontre.'/membres')
            ->assertUnprocessable()->assertJsonValidationErrors('rencontre');

        $this->postJson('/api/v1/rencontres/'.$horsPortee->id_rencontre.'/membres')
            ->assertUnprocessable()->assertJsonValidationErrors('rencontre');

        $this->postJson('/api/v1/rencontres/'.$valide->id_rencontre.'/membres')
            ->assertCreated();
    }

    public function test_un_utilisateur_bloque_ne_peut_pas_s_inscrire_ni_rejoindre(): void
    {
        [$sarah, $alex] = $this->duo();
        $evenement = $this->creerEvenement($sarah, 'actif');
        $rencontre = $this->creerRencontre($sarah, 'ouverte');

        app(BlocageService::class)->bloquer($sarah, $alex);

        Sanctum::actingAs($alex);

        $this->postJson('/api/v1/evenements/'.$evenement->id_evenement.'/inscriptions')
            ->assertUnprocessable()->assertJsonValidationErrors('evenement');

        $this->postJson('/api/v1/rencontres/'.$rencontre->id_rencontre.'/membres')
            ->assertUnprocessable()->assertJsonValidationErrors('rencontre');
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function duo(): array
    {
        $geo = $this->creerContexteGeo();

        return [
            $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']),
            $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']),
        ];
    }

    private function dates(): array
    {
        return [
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(3)->toDateString(),
        ];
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

    private function creerAnnonce(User $auteur): Annonce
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
            'statut' => 'active',
        ]);
    }

    private function creerDemande(User $auteur): DemandeAide
    {
        return DemandeAide::create([
            'id_utilisateur' => $auteur->id_utilisateur,
            'id_quartier' => $auteur->id_quartier,
            'id_ville' => $auteur->id_ville,
            'id_pays' => $auteur->ville->region->pays->id_pays,
            'titre' => 'Demande de test',
            'description' => 'Contenu',
            'portee' => 'quartier',
            'statut' => 'ouverte',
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
