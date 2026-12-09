<?php
declare(strict_types=1);

use App\Controller\EventController;
use App\Core\Router;

// Table de routage : nom de la route, chemin, [classe du contrôleur, méthode]
return static function (Router $r): void {
    $r->get('accueil',       '/',                     [EventController::class, 'index']);
    $r->get('event_detail',  '/evenements/{id:\d+}',  [EventController::class, 'show']);

    // TODO (voir le cahier des charges) : inscription, authentification, administration, PDF…
};
