<?php
declare(strict_types=1);

// MODÈLE de configuration locale. Étapes :
//   1. copiez ce fichier :  cp config/local.example.php config/local.php
//   2. adaptez les valeurs à VOTRE machine (chaque membre du binôme a son propre local.php)
// config/local.php est ignoré par Git : il ne sera jamais publié. Ne mettez ici que ce qui change.
return [
    'debug' => true,
    'db' => [
        'user' => 'root',
        'pass' => '',        // mot de passe MariaDB de votre machine
    ],
];
