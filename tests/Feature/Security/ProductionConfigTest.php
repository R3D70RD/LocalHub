<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Traduction\TraducteurLibreTranslate;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_modele_de_production_est_sur(): void
    {
        $contenu = (string) file_get_contents(base_path('.env.production.example'));

        $this->assertStringContainsString('APP_ENV=production', $contenu);
        $this->assertStringContainsString('APP_DEBUG=false', $contenu);
        $this->assertStringContainsString('SESSION_SECURE_COOKIE=true', $contenu);
        $this->assertStringContainsString('CORS_ALLOWED_ORIGINS=https://', $contenu);
    }

    public function test_le_seeder_ne_cree_aucun_admin_sans_identifiants(): void
    {
        config(['admin.email' => null, 'admin.password' => null]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::query()->where('role', User::ROLE_MANAGER)->count());
    }

    public function test_libretranslate_refuse_les_schemas_non_http_et_les_hotes_non_autorises(): void
    {
        $this->assertFalse((new TraducteurLibreTranslate('file:///etc/passwd'))->estDisponible());
        $this->assertFalse((new TraducteurLibreTranslate('gopher://interne'))->estDisponible());
        $this->assertFalse((new TraducteurLibreTranslate('https://interne.test', null, ['translate.local']))->estDisponible());
        $this->assertTrue((new TraducteurLibreTranslate('https://translate.local', null, ['translate.local']))->estDisponible());
        $this->assertTrue((new TraducteurLibreTranslate('https://translate.local'))->estDisponible());
    }
}
