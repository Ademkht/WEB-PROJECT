<?php
declare(strict_types=1);

use App\Controller\AuthController;
use App\Controller\EventController;
use App\Controller\RegistrationController;
use App\Core\Router;

// Table de routage : nom de la route, chemin, [classe du contrôleur, méthode]
return static function (Router $r): void {
    $r->get('accueil',       '/',                     [EventController::class, 'index']);
    $r->get('event_detail',  '/evenements/{id:\d+}',  [EventController::class, 'show']);

    $r->get('login',         '/connexion',            [AuthController::class, 'loginForm']);
    $r->post('login_submit', '/connexion',            [AuthController::class, 'login']);

    $r->get('register',      '/inscription',          [AuthController::class, 'registerForm']);
    $r->post('register_submit', '/inscription',       [AuthController::class, 'register']);

    $r->post('logout', '/deconnexion', [AuthController::class, 'logout']);

    $r->post('evenement_inscription',    '/evenements/{id:\d+}/inscription',    [RegistrationController::class, 'create']);
    $r->post('evenement_desinscription', '/evenements/{id:\d+}/desinscription', [RegistrationController::class, 'delete']);
    $r->get('mes_inscriptions',          '/mes-inscriptions',                   [RegistrationController::class, 'index']);
    // TODO (voir le cahier des charges) : inscription, authentification, administration, PDF…
};

