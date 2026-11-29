<?php

/**
 * Routes publiques (site vitrine) + authentification.
 *
 * @var \App\Core\Router $router
 */

use App\Controllers\Auth\LoginController;
use App\Controllers\Auth\TwoFactorController;
use App\Controllers\Front\AccountController;
use App\Controllers\Front\ActeurController;
use App\Controllers\Front\FilmController;
use App\Controllers\Front\HomeController;
use App\Controllers\Front\LieuController;
use App\Controllers\Front\TranslateController;

// Site public
$router->get('/', [HomeController::class, 'index']);
$router->get('/recherche', [HomeController::class, 'search']);
$router->get('/a-propos', [HomeController::class, 'about']);
$router->post('/traduction', [TranslateController::class, 'translate']);
$router->post('/actualites/vu', [\App\Controllers\Front\NewsController::class, 'seen']);
$router->get('/hors-ligne', [HomeController::class, 'offline']);

$router->get('/films', [FilmController::class, 'index']);
$router->get('/series', [FilmController::class, 'series']);
$router->get('/series/{slug}', [FilmController::class, 'show']);
$router->get('/films/{slug}', [FilmController::class, 'show']);

$router->get('/acteurs', [ActeurController::class, 'index']);
$router->get('/acteurs/{id}', [ActeurController::class, 'show']);

$router->get('/lieux', [LieuController::class, 'index']);
$router->get('/lieux/{id}', [LieuController::class, 'show']);
$router->get('/lieux/{id}/visuel', [LieuController::class, 'visual']);

// Authentification
$router->group(['middleware' => ['guest']], static function ($router): void {
    $router->get('/connexion', [LoginController::class, 'show']);
    $router->post('/connexion', [LoginController::class, 'login']);
    $router->get('/connexion/2fa', [TwoFactorController::class, 'show']);
    $router->post('/connexion/2fa', [TwoFactorController::class, 'verify']);
});

$router->post('/deconnexion', [LoginController::class, 'logout']);

// Espace personnel (tout compte connecté — espace principal des membres « Lecteur »)
$router->group(['middleware' => ['auth']], static function ($router): void {
    $router->get('/session/ping', [\App\Controllers\Auth\SessionController::class, 'ping']);
    $router->get('/mon-compte', [AccountController::class, 'show']);
    $router->get('/mon-compte/guide/telecharger', [AccountController::class, 'guide']);
    $router->post('/mon-compte', [AccountController::class, 'update']);
    $router->post('/mon-compte/mot-de-passe', [AccountController::class, 'password']);
    $router->post('/favoris', [AccountController::class, 'favorite']);
    $router->post('/films/{id}/note', [\App\Controllers\Front\RatingController::class, 'rate']);
});
