<?php

namespace App\Providers;

use App\Services\Traduction\Traducteur;
use App\Services\Traduction\TraducteurFactice;
use App\Services\Traduction\TraducteurLibreTranslate;
use App\Services\Traduction\TraducteurOff;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(Traducteur::class, function () {
            return match (config('traduction.driver')) {
                'factice' => new TraducteurFactice,
                'libretranslate' => new TraducteurLibreTranslate(
                    config('traduction.libretranslate.url'),
                    config('traduction.libretranslate.api_key'),
                    config('traduction.libretranslate.allowed_hosts', []),
                ),
                default => new TraducteurOff,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Limite générale de l'API : protège aussi les routes publiques en
        // lecture. Les limites plus strictes ci-dessous s'ajoutent aux routes
        // sensibles (après `auth`, donc la clé peut être l'utilisateur).
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));

        RateLimiter::for('inscription', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('messages', fn (Request $request) => Limit::perMinute(30)->by($this->cle($request)));

        RateLimiter::for('signalements', fn (Request $request) => Limit::perMinute(10)->by($this->cle($request)));

        RateLimiter::for('notifications', fn (Request $request) => Limit::perMinute(60)->by($this->cle($request)));

        RateLimiter::for('mutations', fn (Request $request) => Limit::perMinute(60)->by($this->cle($request)));

        Schema::defaultStringLength(191);
    }

    private function cle(Request $request): string
    {
        return (string) ($request->user()?->id_utilisateur ?? $request->ip());
    }
}
