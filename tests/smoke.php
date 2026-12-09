<?php
declare(strict_types=1);
// Diagnostic d'installation : php tests/smoke.php
// Vérifie PHP, la configuration, la base de données, les dépendances. Ne modifie rien.

$racine = dirname(__DIR__);
$ko = 0;
function etape(string $libelle, bool $ok, string $aide = '', bool $bloquant = true): void
{
    global $ko;
    echo ($ok ? '[ OK ] ' : ($bloquant ? '[ KO ] ' : '[ !! ] ')) . $libelle . "\n";
    if (!$ok) {
        if ($bloquant) { $ko++; }
        if ($aide !== '') { echo '       -> ' . $aide . "\n"; }
    }
}

etape('PHP ' . PHP_VERSION . ' (>= 8.2 requis)', PHP_VERSION_ID >= 80200, 'Utilisez le PHP de XAMPP 8.2 ou plus.');
etape('vendor/autoload.php présent', is_file($racine . '/vendor/autoload.php'), 'Lancez « composer install » à la racine du projet.');
if (!is_file($racine . '/vendor/autoload.php')) { echo "\nArrêt : sans dépendances, le reste ne peut pas être testé.\n"; exit(1); }
require $racine . '/vendor/autoload.php';

use App\Core\{Config, Database};

etape('config/app.php présent (versionné)', is_file($racine . '/config/app.php'));
etape('config/local.php présent (votre configuration locale)', is_file($racine . '/config/local.php'),
    'Copiez config/local.example.php vers config/local.php puis adaptez-le.');
$pilote = (string) Config::get('db.driver', 'mysql');
etape("Extension PHP pdo_$pilote", extension_loaded("pdo_$pilote"), "Activez extension=pdo_$pilote dans php.ini (XAMPP : bouton Config d'Apache).");
etape('Extensions mbstring, openssl, zlib (tc-lib-pdf)', extension_loaded('mbstring') && extension_loaded('openssl') && extension_loaded('zlib'),
    'Activez-les dans php.ini.', false);
etape('Dossiers storage/ inscriptibles', is_writable($racine . '/storage/logs') && is_writable($racine . '/storage/cache'),
    'Vérifiez les droits sur storage/logs et storage/cache.');
etape('Twig installé', class_exists(\Twig\Environment::class), 'composer install');
etape('Mode debug actif (développement)', (bool) Config::get('debug'), 'Mettez \'debug\' => true dans config/local.php.', false);

try {
    $pdo = Database::getInstance()->pdo();
    etape('Connexion à la base ' . ($pilote === 'mysql' ? Config::get('db.name') : '(' . $pilote . ')'), true);
    foreach (['users', 'categories', 'events', 'registrations', 'logs'] as $table) {
        try {
            $n = (int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            etape("Table $table ($n ligne" . ($n > 1 ? 's' : '') . ')', true);
        } catch (Throwable) {
            etape("Table $table", false, 'Importez db/schema.sql puis db/seed.sql (phpMyAdmin > Importer).');
        }
    }
} catch (Throwable $e) {
    etape('Connexion à la base de données', false, $e->getMessage() . ' — vérifiez que MariaDB est démarré et config/local.php.');
}

$polices = $racine . '/vendor/tecnickcom/tc-lib-pdf-font/target/fonts';
etape('tc-lib-pdf installé', class_exists(\Com\Tecnick\Pdf\Tcpdf::class), 'composer install (voir README, étape PDF).', false);
etape('Polices PDF générées', is_dir($polices), 'composer run tc-lib-pdf-fonts (téléchargement ~140 Mo, une seule fois).', false);

echo $ko === 0 ? "\nInstallation correcte.\n" : "\n$ko problème(s) bloquant(s) à corriger.\n";
exit($ko === 0 ? 0 : 1);
