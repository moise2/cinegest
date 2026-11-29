<?php

/**
 * Routes du back-office — toutes protégées par authentification + permissions.
 *
 * @var \App\Core\Router $router
 */

use App\Controllers\Admin\ActeurController;
use App\Controllers\Admin\ActivityController;
use App\Controllers\Admin\ContratController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\EquipeController;
use App\Controllers\Admin\FilmController;
use App\Controllers\Admin\GuideController;
use App\Controllers\Admin\LieuController;
use App\Controllers\Admin\NotificationController;
use App\Controllers\Admin\ProfileController;
use App\Controllers\Admin\RoleController;
use App\Controllers\Admin\SceneController;
use App\Controllers\Admin\TechnicienController;
use App\Controllers\Admin\UserController;

$router->group(['prefix' => '/admin', 'middleware' => ['auth', 'staff']], static function ($router): void {

    // Guide d'utilisation (adapté au profil de chacun)
    $router->get('/guide', [GuideController::class, 'index']);
    $router->get('/guide/telecharger', [GuideController::class, 'download']);

    // Profil & sécurité du compte (accessible à tout utilisateur connecté)
    $router->get('/profil', [ProfileController::class, 'show']);
    $router->post('/profil', [ProfileController::class, 'update']);
    $router->post('/profil/password', [ProfileController::class, 'password']);
    $router->post('/profil/2fa/enable', [ProfileController::class, 'enableTwoFactor']);
    $router->post('/profil/2fa/confirm', [ProfileController::class, 'confirmTwoFactor']);
    $router->post('/profil/2fa/cancel', [ProfileController::class, 'cancelTwoFactor']);
    $router->post('/profil/2fa/disable', [ProfileController::class, 'disableTwoFactor']);
    $router->post('/profil/2fa/recovery', [ProfileController::class, 'regenerateCodes']);

    // Notifications (personnelles, accessibles à tout utilisateur connecté)
    $router->get('/notifications', [NotificationController::class, 'index']);
    $router->get('/notifications/poll', [NotificationController::class, 'poll']);
    $router->get('/notifications/{id}', [NotificationController::class, 'open']);
    $router->post('/notifications/read-all', [NotificationController::class, 'readAll']);
    $router->post('/notifications/clear', [NotificationController::class, 'clear']);

    // Tableau de bord
    $router->get('/', [DashboardController::class, 'index'])->middleware('can:dashboard.view');

    // Production
    $router->resource('/films', FilmController::class, 'films');
    $router->post('/films/{id}/casting', [FilmController::class, 'addCasting'])->middleware('can:films.edit');
    $router->delete('/films/{id}/casting/{acteurId}', [FilmController::class, 'removeCasting'])->middleware('can:films.edit');
    $router->post('/films/{id}/equipes', [FilmController::class, 'attachEquipe'])->middleware('can:films.edit');
    $router->post('/films/{id}/saisons', [FilmController::class, 'addSaison'])->middleware('can:films.edit');
    $router->delete('/films/{id}/saisons/{saisonId}', [FilmController::class, 'deleteSaison'])->middleware('can:films.edit');
    $router->post('/films/{id}/episodes', [FilmController::class, 'addEpisode'])->middleware('can:films.edit');
    $router->delete('/films/{id}/episodes/{episodeId}', [FilmController::class, 'deleteEpisode'])->middleware('can:films.edit');
    $router->delete('/films/{id}/equipes/{equipeId}', [FilmController::class, 'detachEquipe'])->middleware('can:films.edit');

    $router->resource('/scenes', SceneController::class, 'scenes');
    $router->post('/scenes/{id}/acteurs', [SceneController::class, 'syncActeurs'])->middleware('can:scenes.edit');

    $router->resource('/lieux', LieuController::class, 'lieux');

    // Casting & équipes
    $router->resource('/acteurs', ActeurController::class, 'acteurs');
    $router->resource('/equipes', EquipeController::class, 'equipes');
    $router->resource('/techniciens', TechnicienController::class, 'techniciens');
    $router->get('/contrats/{id}/imprimer', [ContratController::class, 'print'])->middleware('can:contrats.view');
    $router->resource('/contrats', ContratController::class, 'contrats');

    // Administration
    $router->resource('/users', UserController::class, 'users');
    $router->post('/users/{id}/2fa/reset', [UserController::class, 'resetTwoFactor'])->middleware('can:users.edit');
    $router->resource('/roles', RoleController::class, 'roles');
    // Journal et historique des utilisateurs : réservés au super administrateur
    $router->get('/logs', [ActivityController::class, 'index'])->middleware('super');
    $router->get('/users/{id}/historique', [ActivityController::class, 'user'])->middleware('super');
});
