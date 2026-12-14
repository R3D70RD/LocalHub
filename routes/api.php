<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AnnonceController;
use App\Http\Controllers\Api\AnnonceMessageController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvisPretController;
use App\Http\Controllers\Api\BlocageController;
use App\Http\Controllers\Api\CommentaireController;
use App\Http\Controllers\Api\CompteController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\DemandeAideController;
use App\Http\Controllers\Api\EvenementController;
use App\Http\Controllers\Api\FilController;
use App\Http\Controllers\Api\InscriptionEvenementController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\ModerationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OffreAideController;
use App\Http\Controllers\Api\OffreAnnonceController;
use App\Http\Controllers\Api\OutilController;
use App\Http\Controllers\Api\PretController;
use App\Http\Controllers\Api\PublicationController;
use App\Http\Controllers\Api\ReactionController;
use App\Http\Controllers\Api\RechercheController;
use App\Http\Controllers\Api\ReferenceController;
use App\Http\Controllers\Api\RencontreController;
use App\Http\Controllers\Api\RencontreMembreController;
use App\Http\Controllers\Api\SignalementController;
use App\Http\Controllers\Api\SuiviController;
use App\Http\Controllers\Api\TraductionController;
use App\Http\Controllers\Api\UtilisateurController;
use App\Http\Middleware\EnsureManager;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'statut' => 'ok',
    'version' => 'v1',
    'application' => config('app.name'),
]));

// Authentification mobile (jetons Sanctum). L'API n'exige pas de reCAPTCHA.
Route::post('/auth/token', [AuthController::class, 'store'])
    ->middleware('throttle:auth');
Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:auth');
Route::post('/auth/register', [AuthController::class, 'register'])
    ->middleware('throttle:inscription');

// Données de référence pour l'inscription et les formulaires mobiles.
Route::get('/villes', [ReferenceController::class, 'villes']);
Route::get('/categories', [ReferenceController::class, 'categories']);

// Lecture publique du fil et des entités.
Route::get('/fil', [FilController::class, 'index']);
Route::get('/recherche/publications', [RechercheController::class, 'publications']);
Route::get('/utilisateurs/{utilisateur}', [UtilisateurController::class, 'show'])
    ->whereNumber('utilisateur');
Route::get('/publications', [PublicationController::class, 'index']);
Route::get('/publications/{publication}', [PublicationController::class, 'show'])->whereNumber('publication');
Route::get('/outils', [OutilController::class, 'index']);
Route::get('/outils/{outil}', [OutilController::class, 'show'])->whereNumber('outil');
Route::get('/demandes-aide', [DemandeAideController::class, 'index']);
Route::get('/demandes-aide/{demande}', [DemandeAideController::class, 'show'])->whereNumber('demande');
Route::get('/annonces', [AnnonceController::class, 'index']);
Route::get('/annonces/{annonce}', [AnnonceController::class, 'show'])->whereNumber('annonce');
Route::get('/evenements', [EvenementController::class, 'index']);
Route::get('/evenements/{evenement}', [EvenementController::class, 'show'])->whereNumber('evenement');
Route::get('/rencontres', [RencontreController::class, 'index']);
Route::get('/rencontres/{rencontre}', [RencontreController::class, 'show'])->whereNumber('rencontre');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'destroy']);

    // Compte et profil (parité avec /compte du Web).
    Route::get('/compte', [CompteController::class, 'show']);
    Route::match(['post', 'put', 'patch'], '/compte/profil', [CompteController::class, 'updateProfil']);
    Route::match(['put', 'patch'], '/compte/localisation', [CompteController::class, 'updateLocalisation']);
    Route::match(['put', 'patch'], '/compte/mot-de-passe', [CompteController::class, 'updatePassword']);
    Route::match(['put', 'patch'], '/compte/langue', [CompteController::class, 'updateLocale']);
    Route::delete('/compte', [CompteController::class, 'destroy']);

    Route::post('/publications', [PublicationController::class, 'store']);
    Route::match(['put', 'patch'], '/publications/{publication}', [PublicationController::class, 'update'])->whereNumber('publication');
    Route::delete('/publications/{publication}', [PublicationController::class, 'destroy'])->whereNumber('publication');

    Route::post('/publications/{publication}/commentaires', [CommentaireController::class, 'store'])
        ->middleware('throttle:messages')->whereNumber('publication');
    Route::post('/publications/{publication}/reactions', [ReactionController::class, 'toggle'])
        ->middleware('throttle:messages')->whereNumber('publication');
    Route::post('/publications/{publication}/traduire', [TraductionController::class, 'traduirePublication'])
        ->middleware('throttle:30,1')->whereNumber('publication');

    Route::delete('/medias/{media}', [MediaController::class, 'destroy'])->whereNumber('media');

    Route::post('/outils', [OutilController::class, 'store']);
    Route::match(['put', 'patch'], '/outils/{outil}', [OutilController::class, 'update'])->whereNumber('outil');
    Route::delete('/outils/{outil}', [OutilController::class, 'destroy'])->whereNumber('outil');

    Route::get('/prets', [PretController::class, 'index']);
    Route::post('/outils/{outil}/prets', [PretController::class, 'store'])->whereNumber('outil');
    Route::get('/prets/{pret}', [PretController::class, 'show'])->whereNumber('pret');
    Route::post('/prets/{pret}/transition', [PretController::class, 'transition'])
        ->middleware('throttle:mutations')->whereNumber('pret');
    Route::get('/prets/{pret}/messages', [PretController::class, 'messages'])->whereNumber('pret');
    Route::post('/prets/{pret}/messages', [PretController::class, 'storeMessage'])
        ->middleware('throttle:messages')->whereNumber('pret');

    // Demandes d'aide
    Route::post('/demandes-aide', [DemandeAideController::class, 'store']);
    Route::match(['put', 'patch'], '/demandes-aide/{demande}', [DemandeAideController::class, 'update'])->whereNumber('demande');
    Route::delete('/demandes-aide/{demande}', [DemandeAideController::class, 'destroy'])->whereNumber('demande');
    Route::post('/demandes-aide/{demande}/offres', [OffreAideController::class, 'store'])
        ->middleware('throttle:mutations')->whereNumber('demande');

    // Marché
    Route::post('/annonces', [AnnonceController::class, 'store']);
    Route::match(['put', 'patch'], '/annonces/{annonce}', [AnnonceController::class, 'update'])->whereNumber('annonce');
    Route::delete('/annonces/{annonce}', [AnnonceController::class, 'destroy'])->whereNumber('annonce');
    Route::post('/annonces/{annonce}/offres', [OffreAnnonceController::class, 'store'])
        ->middleware('throttle:mutations')->whereNumber('annonce');
    Route::post('/annonces/{annonce}/messages', [AnnonceMessageController::class, 'store'])
        ->middleware('throttle:messages')->whereNumber('annonce');

    // Événements
    Route::post('/evenements', [EvenementController::class, 'store']);
    Route::match(['put', 'patch'], '/evenements/{evenement}', [EvenementController::class, 'update'])->whereNumber('evenement');
    Route::delete('/evenements/{evenement}', [EvenementController::class, 'destroy'])->whereNumber('evenement');
    Route::post('/evenements/{evenement}/inscriptions', [InscriptionEvenementController::class, 'store'])
        ->middleware('throttle:mutations')->whereNumber('evenement');
    Route::delete('/evenements/{evenement}/inscriptions', [InscriptionEvenementController::class, 'destroy'])
        ->middleware('throttle:mutations')->whereNumber('evenement');

    // Rencontres
    Route::post('/rencontres', [RencontreController::class, 'store']);
    Route::match(['put', 'patch'], '/rencontres/{rencontre}', [RencontreController::class, 'update'])->whereNumber('rencontre');
    Route::delete('/rencontres/{rencontre}', [RencontreController::class, 'destroy'])->whereNumber('rencontre');
    Route::post('/rencontres/{rencontre}/membres', [RencontreMembreController::class, 'store'])
        ->middleware('throttle:mutations')->whereNumber('rencontre');
    Route::delete('/rencontres/{rencontre}/membres', [RencontreMembreController::class, 'destroy'])
        ->middleware('throttle:mutations')->whereNumber('rencontre');

    // Confiance / sécurité
    Route::post('/signalements', [SignalementController::class, 'store'])
        ->middleware('throttle:signalements');
    Route::get('/moderation', [ModerationController::class, 'index'])->middleware(EnsureManager::class);
    Route::post('/moderation/{signalement}/traiter', [ModerationController::class, 'traiter'])
        ->middleware([EnsureManager::class, 'throttle:mutations'])->whereNumber('signalement');
    Route::get('/utilisateurs', [UtilisateurController::class, 'index']);
    Route::get('/blocages', [BlocageController::class, 'index']);
    Route::post('/utilisateurs/{utilisateur}/bloquer', [BlocageController::class, 'store'])
        ->middleware('throttle:mutations')->whereNumber('utilisateur');
    Route::delete('/utilisateurs/{utilisateur}/bloquer', [BlocageController::class, 'destroy'])
        ->middleware('throttle:mutations')->whereNumber('utilisateur');
    Route::post('/prets/{pret}/avis', [AvisPretController::class, 'store'])
        ->middleware('throttle:mutations')->whereNumber('pret');

    // Administration (gestionnaire uniquement)
    Route::get('/administration', [AdminController::class, 'index'])->middleware(EnsureManager::class);
    Route::delete('/administration/images/{media}', [AdminController::class, 'destroyImage'])
        ->middleware([EnsureManager::class, 'throttle:mutations'])->whereNumber('media');

    // Messagerie privée
    Route::get('/messages', [ConversationController::class, 'index']);
    Route::post('/messages', [ConversationController::class, 'demarrer'])
        ->middleware('throttle:messages');
    Route::get('/messages/{conversation}', [ConversationController::class, 'show'])->whereNumber('conversation');
    Route::post('/messages/{conversation}', [ConversationController::class, 'store'])
        ->middleware('throttle:messages')->whereNumber('conversation');
    Route::delete('/messages/{conversation}/messages/{message}', [ConversationController::class, 'destroyMessage'])
        ->middleware('throttle:mutations')
        ->whereNumber('conversation')
        ->whereNumber('message');

    // Suivi de publication
    Route::post('/publications/{publication}/suivre', [SuiviController::class, 'store'])
        ->middleware('throttle:mutations')->whereNumber('publication');
    Route::delete('/publications/{publication}/suivre', [SuiviController::class, 'destroy'])
        ->middleware('throttle:mutations')->whereNumber('publication');

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'toutLire'])
        ->middleware('throttle:notifications');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'lire'])
        ->middleware('throttle:notifications')->whereNumber('notification');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'ouvrir'])
        ->middleware('throttle:notifications')->whereNumber('notification');
});
