<?php

namespace Tests\Feature\Security;

use App\Http\Controllers\CompteController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EndpointCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_methode_de_profil_morte_a_ete_supprimee(): void
    {
        $this->assertFalse(method_exists(CompteController::class, 'updateProfile'));
    }

    public function test_la_route_web_d_edition_des_publications_est_numerique(): void
    {
        $route = collect(Route::getRoutes())->first(
            fn ($route) => $route->uri() === 'publications/{publication}'
                && in_array('PUT', $route->methods(), true),
        );

        $this->assertNotNull($route);
        $this->assertSame('[0-9]+', $route->wheres['publication']);
    }

    public function test_on_ne_peut_pas_se_bloquer_ou_se_debloquer_soi_meme(): void
    {
        $utilisateur = User::factory()->create();
        Sanctum::actingAs($utilisateur);

        $this->postJson('/api/v1/utilisateurs/'.$utilisateur->id_utilisateur.'/bloquer')
            ->assertStatus(422);

        $this->deleteJson('/api/v1/utilisateurs/'.$utilisateur->id_utilisateur.'/bloquer')
            ->assertStatus(422);
    }
}
