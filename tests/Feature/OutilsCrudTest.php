<?php

namespace Tests\Feature;

use App\Models\Outil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreeContexteGeo;
use Tests\TestCase;

class OutilsCrudTest extends TestCase
{
    use CreeContexteGeo;
    use RefreshDatabase;

    public function test_un_utilisateur_peut_creer_lire_modifier_et_supprimer_un_outil(): void
    {
        $geo = $this->creerContexteGeo();
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $this->actingAs($alex)->get(route('outils.index'))->assertOk();
        $this->actingAs($alex)->get(route('outils.create'))->assertOk();

        $this->actingAs($alex)->post(route('outils.store'), [
            'titre' => 'Perceuse sans fil',
            'description' => 'Deux batteries incluses.',
            'portee' => 'quartier',
            'etat' => 'bon',
        ])->assertRedirect();

        $outil = Outil::query()->where('titre', 'Perceuse sans fil')->firstOrFail();
        $this->assertSame($alex->id_utilisateur, $outil->id_proprietaire);
        $this->assertSame('actif', $outil->statut);

        $this->actingAs($alex)->get(route('outils.show', $outil))
            ->assertOk()
            ->assertSee('Perceuse sans fil');

        $this->actingAs($alex)->get(route('outils.edit', $outil))->assertOk();

        $this->actingAs($alex)->put(route('outils.update', $outil), [
            'titre' => 'Perceuse filaire',
            'description' => 'Filaire, 800 W.',
            'portee' => 'ville',
            'etat' => 'usage',
        ])->assertRedirect();

        $outil->refresh();
        $this->assertSame('Perceuse filaire', $outil->titre);
        $this->assertSame('ville', $outil->portee->value);

        $this->actingAs($alex)->delete(route('outils.destroy', $outil))->assertRedirect();
        $this->assertDatabaseMissing('outil', ['id_outil' => $outil->id_outil]);
    }

    public function test_un_autre_utilisateur_ne_peut_pas_modifier_ni_supprimer_un_outil(): void
    {
        $geo = $this->creerContexteGeo();
        $sarah = $this->utilisateurGeo('Gagnon', $geo['montreal'], $geo['plateau']);
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $outil = $this->outil($sarah);

        $this->actingAs($alex)->get(route('outils.edit', $outil))->assertForbidden();
        $this->actingAs($alex)->put(route('outils.update', $outil), [
            'titre' => 'Piraté',
            'description' => 'Tentative',
        ])->assertForbidden();
        $this->actingAs($alex)->delete(route('outils.destroy', $outil))->assertForbidden();

        $this->assertDatabaseHas('outil', ['id_outil' => $outil->id_outil, 'titre' => 'Perceuse']);
    }

    public function test_la_creation_refuse_les_champs_invalides(): void
    {
        $geo = $this->creerContexteGeo();
        $alex = $this->utilisateurGeo('Tremblay', $geo['montreal'], $geo['plateau']);

        $this->actingAs($alex)->post(route('outils.store'), [
            'titre' => '',
            'description' => '',
            'portee' => 'galaxie',
        ])->assertSessionHasErrors(['titre', 'description', 'portee']);
    }

    private function outil(User $proprietaire): Outil
    {
        return Outil::create([
            'id_proprietaire' => $proprietaire->id_utilisateur,
            'id_quartier' => $proprietaire->id_quartier,
            'id_ville' => $proprietaire->id_ville,
            'id_pays' => $proprietaire->ville->region->pays->id_pays,
            'titre' => 'Perceuse',
            'description' => 'Perceuse sans fil',
            'portee' => 'quartier',
            'etat' => 'bon',
            'disponible' => true,
            'statut' => 'actif',
            'version' => 1,
        ]);
    }
}
