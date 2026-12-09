<?php
declare(strict_types=1);

// Valeurs PAR DÉFAUT de l'application : fichier VERSIONNÉ, sans aucun secret, sûr pour la production.
// Réglages de votre machine (mot de passe MariaDB, debug…) : config/local.php (non versionné).
return [
    'nom'           => 'Gestionnaire d\'événements',
    'debug'         => false,
    'bootstrap_cdn' => false,

    'db' => [
        'driver'  => 'mysql',
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'events_manager',
        'user'    => 'root',
        'pass'    => '',          // ne JAMAIS écrire un vrai mot de passe ici
        'charset' => 'utf8mb4',
    ],

    'log' => [
        'file' => 'storage/logs/app.log',
        'db'   => true,           // écrit aussi dans la table logs (consultée par l'administrateur)
    ],

    'evenements' => [
        'par_page' => 6,
    ],
];
