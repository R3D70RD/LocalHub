<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Publication;
use App\Models\User;
use App\Services\ConversationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreeContexteGeo;
use Tests\TestCase;

class ProfileInteractionTest extends TestCase
{
    use CreeContexteGeo;
    use RefreshDatabase;

    public function test_un_visiteur_est_redirige_avec_une_demande_de_connexion(): void
    {
        $this->get(route('account.show'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_required', true);
    }

    public function test_un_utilisateur_peut_modifier_sa_bio(): void
    {
        $geo = $this->creerContexteGeo();
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $this->actingAs($alex)
            ->post(route('account.profile.update'), ['bio' => 'Amateur de jardinage.'])
            ->assertRedirect();

        $this->assertSame('Amateur de jardinage.', $alex->fresh()->bio);
    }

    public function test_un_utilisateur_peut_changer_de_ville_et_de_quartier(): void
    {
        $geo = $this->creerContexteGeo();
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $this->actingAs($alex)
            ->put(route('account.localisation.update'), [
                'id_ville' => $geo['laval']->id_ville,
                'id_quartier' => null,
            ])
            ->assertRedirect();

        $alex->refresh();
        $this->assertSame($geo['laval']->id_ville, $alex->id_ville);
        $this->assertNull($alex->id_quartier);
        $this->assertNotNull($alex->geohash);
    }

    public function test_un_quartier_d_une_autre_ville_est_refuse(): void
    {
        $geo = $this->creerContexteGeo();
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $this->actingAs($alex)
            ->put(route('account.localisation.update'), [
                'id_ville' => $geo['laval']->id_ville,
                'id_quartier' => $geo['verdun']->id_quartier,
            ])
            ->assertSessionHasErrors('id_quartier');
    }

    public function test_le_profil_public_ne_montre_que_les_publications_visibles(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);
        $voisinLointain = $this->utilisateurGeo('Laval', $geo['laval']);

        $this->publication($sarah, 'Publication de quartier');

        $this->actingAs($alex)
            ->get(route('utilisateurs.show', $sarah))
            ->assertOk()
            ->assertSee('Publication de quartier');

        $this->actingAs($voisinLointain)
            ->get(route('utilisateurs.show', $sarah))
            ->assertOk()
            ->assertDontSee('Publication de quartier');
    }

    public function test_un_profil_bloque_est_inaccessible(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $this->actingAs($alex)->post(route('blocages.store', $sarah))->assertRedirect();

        $this->actingAs($alex)->get(route('utilisateurs.show', $sarah))->assertNotFound();
    }

    public function test_un_message_envoye_peut_etre_supprime_et_reste_visible_en_placeholder(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $service = app(ConversationService::class);
        $conversation = $service->demarrer($alex, $sarah);
        $message = $service->envoyer($conversation, $alex, 'Bonjour Sarah');

        $this->actingAs($alex)
            ->delete(route('conversations.messages.destroy', [$conversation, $message->id_message]))
            ->assertRedirect();

        $this->assertSoftDeleted('message', ['id_message' => $message->id_message]);

        $this->actingAs($sarah)
            ->get(route('conversations.show', $conversation))
            ->assertOk()
            ->assertDontSee('Bonjour Sarah');
    }

    public function test_un_destinataire_ne_peut_pas_supprimer_le_message_d_un_autre(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $service = app(ConversationService::class);
        $conversation = $service->demarrer($alex, $sarah);
        $message = $service->envoyer($conversation, $alex, 'Bonjour Sarah');

        $this->actingAs($sarah)
            ->delete(route('conversations.messages.destroy', [$conversation, $message->id_message]))
            ->assertForbidden();

        $this->assertNotSoftDeleted('message', ['id_message' => $message->id_message]);
    }

    public function test_une_notification_ouvre_la_source_et_est_marquee_comme_lue(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $publication = $this->publication($sarah, 'Publication suivie');

        $notification = Notification::create([
            'type' => 'publication.commentaire',
            'notifiable_type' => $alex->getMorphClass(),
            'notifiable_id' => $alex->id_utilisateur,
            'data' => [
                'titre' => 'Publication suivie',
                'lien' => route('publications.show', $publication),
            ],
        ]);

        $this->actingAs($alex)
            ->get(route('notifications.open', $notification))
            ->assertRedirect(route('publications.show', $publication));

        $this->assertNotNull($notification->fresh()->lu_at);
    }

    public function test_une_notification_ne_redirige_pas_vers_un_lien_externe(): void
    {
        $geo = $this->creerContexteGeo();
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $notification = Notification::create([
            'type' => 'test',
            'notifiable_type' => $alex->getMorphClass(),
            'notifiable_id' => $alex->id_utilisateur,
            'data' => ['lien' => 'https://evil.example/phishing'],
        ]);

        $this->actingAs($alex)
            ->get(route('notifications.open', $notification))
            ->assertRedirect(route('notifications.index'));
    }

    private function publication(User $auteur, string $titre): Publication
    {
        return Publication::create([
            'id_utilisateur' => $auteur->id_utilisateur,
            'id_quartier' => $auteur->id_quartier,
            'id_ville' => $auteur->id_ville,
            'id_pays' => $auteur->ville->region->pays->id_pays,
            'titre' => $titre,
            'description' => 'Contenu',
            'portee' => 'quartier',
            'statut' => 'active',
            'date_creation' => now(),
            'version' => 1,
        ]);
    }
}
