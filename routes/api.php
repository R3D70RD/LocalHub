<?php

use App\Http\Controllers\Api\AnnonceController;
use App\Http\Controllers\Api\AnnonceMessageController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvisPretController;
use App\Http\Controllers\Api\BlocageController;
use App\Http\Controllers\Api\CommentaireController;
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
use App\Http\Controllers\Api\RencontreController;
use App\Http\Controllers\Api\RencontreMembreController;
use App\Http\Controllers\Api\SignalementController;
use App\Http\Controllers\Api\SuiviController;
use App\Http\Middleware\EnsureModerateur;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'statut' => 'ok',
    'version' => 'v1',
    'application' => config('app.name'),
]));

Route::post('/auth/token', [AuthController::class, 'store'])
    ->middleware('throttle:6,1');

// Lecture publique du fil et des entités.
Route::get('/fil', [FilController::class, 'index']);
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

    Route::post('/publications', [PublicationController::class, 'store']);
    Route::match(['put', 'patch'], '/publications/{publication}', [PublicationController::class, 'update'])->whereNumber('publication');
    Route::delete('/publications/{publication}', [PublicationController::class, 'destroy'])->whereNumber('publication');

    Route::post('/publications/{publication}/commentaires', [CommentaireController::class, 'store'])->whereNumber('publication');
    Route::post('/publications/{publication}/reactions', [ReactionController::class, 'toggle'])->whereNumber('publication');

    Route::delete('/medias/{media}', [MediaController::class, 'destroy'])->whereNumber('media');

    Route::post('/outils', [OutilController::class, 'store']);
    Route::match(['put', 'patch'], '/outils/{outil}', [OutilController::class, 'update'])->whereNumber('outil');
    Route::delete('/outils/{outil}', [OutilController::class, 'destroy'])->whereNumber('outil');

    Route::get('/prets', [PretController::class, 'index']);
    Route::post('/outils/{outil}/prets', [PretController::class, 'store'])->whereNumber('outil');
    Route::get('/prets/{pret}', [PretController::class, 'show'])->whereNumber('pret');
    Route::post('/prets/{pret}/transition', [PretController::class, 'transition'])->whereNumber('pret');
    Route::get('/prets/{pret}/messages', [PretController::class, 'messages'])->whereNumber('pret');
    Route::post('/prets/{pret}/messages', [PretController::class, 'storeMessage'])->whereNumber('pret');

    // Demandes d'aide
    Route::post('/demandes-aide', [DemandeAideController::class, 'store']);
    Route::match(['put', 'patch'], '/demandes-aide/{demande}', [DemandeAideController::class, 'update'])->whereNumber('demande');
    Route::delete('/demandes-aide/{demande}', [DemandeAideController::class, 'destroy'])->whereNumber('demande');
    Route::post('/demandes-aide/{demande}/offres', [OffreAideController::class, 'store'])->whereNumber('demande');

    // Marché
    Route::post('/annonces', [AnnonceController::class, 'store']);
    Route::match(['put', 'patch'], '/annonces/{annonce}', [AnnonceController::class, 'update'])->whereNumber('annonce');
    Route::delete('/annonces/{annonce}', [AnnonceController::class, 'destroy'])->whereNumber('annonce');
    Route::post('/annonces/{annonce}/offres', [OffreAnnonceController::class, 'store'])->whereNumber('annonce');
    Route::post('/annonces/{annonce}/messages', [AnnonceMessageController::class, 'store'])->whereNumber('annonce');

    // Événements
    Route::post('/evenements', [EvenementController::class, 'store']);
    Route::match(['put', 'patch'], '/evenements/{evenement}', [EvenementController::class, 'update'])->whereNumber('evenement');
    Route::delete('/evenements/{evenement}', [EvenementController::class, 'destroy'])->whereNumber('evenement');
    Route::post('/evenements/{evenement}/inscriptions', [InscriptionEvenementController::class, 'store'])->whereNumber('evenement');
    Route::delete('/evenements/{evenement}/inscriptions', [InscriptionEvenementController::class, 'destroy'])->whereNumber('evenement');

    // Rencontres
    Route::post('/rencontres', [RencontreController::class, 'store']);
    Route::match(['put', 'patch'], '/rencontres/{rencontre}', [RencontreController::class, 'update'])->whereNumber('rencontre');
    Route::delete('/rencontres/{rencontre}', [RencontreController::class, 'destroy'])->whereNumber('rencontre');
    Route::post('/rencontres/{rencontre}/membres', [RencontreMembreController::class, 'store'])->whereNumber('rencontre');
    Route::delete('/rencontres/{rencontre}/membres', [RencontreMembreController::class, 'destroy'])->whereNumber('rencontre');

    // Confiance / sécurité
    Route::post('/signalements', [SignalementController::class, 'store']);
    Route::get('/moderation', [ModerationController::class, 'index'])->middleware(EnsureModerateur::class);
    Route::post('/moderation/{signalement}/traiter', [ModerationController::class, 'traiter'])->middleware(EnsureModerateur::class)->whereNumber('signalement');
    Route::post('/utilisateurs/{utilisateur}/bloquer', [BlocageController::class, 'store'])->whereNumber('utilisateur');
    Route::delete('/utilisateurs/{utilisateur}/bloquer', [BlocageController::class, 'destroy'])->whereNumber('utilisateur');
    Route::post('/prets/{pret}/avis', [AvisPretController::class, 'store'])->whereNumber('pret');

    // Messagerie privée
    Route::get('/messages', [ConversationController::class, 'index']);
    Route::post('/messages', [ConversationController::class, 'demarrer']);
    Route::get('/messages/{conversation}', [ConversationController::class, 'show'])->whereNumber('conversation');
    Route::post('/messages/{conversation}', [ConversationController::class, 'store'])->whereNumber('conversation');

    // Suivi de publication
    Route::post('/publications/{publication}/suivre', [SuiviController::class, 'store'])->whereNumber('publication');
    Route::delete('/publications/{publication}/suivre', [SuiviController::class, 'destroy'])->whereNumber('publication');

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'toutLire']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'lire'])->whereNumber('notification');
});
