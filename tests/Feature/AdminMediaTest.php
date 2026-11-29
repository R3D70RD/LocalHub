<?php

namespace Tests\Feature;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreeContexteGeo;
use Tests\TestCase;

class AdminMediaTest extends TestCase
{
    use CreeContexteGeo;
    use RefreshDatabase;

    public function test_le_tableau_de_bord_utilise_la_table_media(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $administrateur = User::factory()->create(['role' => User::ROLE_MANAGER]);

        $publication = $this->publication($sarah);
        $publication->medias()->create([
            'chemin' => 'publications/demo.jpg',
            'type' => 'image',
            'ordre' => 1,
        ]);

        $this->actingAs($administrateur)
            ->get(route('admin.index'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['images'] === 1)
            ->assertViewHas('images', fn ($images) => $images->count() === 1);
    }

    public function test_un_administrateur_peut_supprimer_une_image(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $administrateur = User::factory()->create(['role' => User::ROLE_MANAGER]);

        $publication = $this->publication($sarah);
        $media = $publication->medias()->create([
            'chemin' => 'publications/demo.jpg',
            'type' => 'image',
            'ordre' => 1,
        ]);

        $this->actingAs($administrateur)
            ->delete(route('admin.images.destroy', $media))
            ->assertRedirect();

        $this->assertDatabaseMissing('media', ['id_media' => $media->id_media]);
    }

    public function test_un_membre_ne_peut_pas_acceder_au_tableau_de_bord(): void
    {
        $geo = $this->creerContexteGeo();
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $this->actingAs($alex)->get(route('admin.index'))->assertForbidden();
    }

    private function publication(User $auteur): Publication
    {
        return Publication::create([
            'id_utilisateur' => $auteur->id_utilisateur,
            'id_quartier' => $auteur->id_quartier,
            'id_ville' => $auteur->id_ville,
            'id_pays' => $auteur->ville->region->pays->id_pays,
            'titre' => 'Publication avec image',
            'description' => 'Contenu',
            'portee' => 'quartier',
            'statut' => 'active',
            'date_creation' => now(),
            'version' => 1,
        ]);
    }
}
