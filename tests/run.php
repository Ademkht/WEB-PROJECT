<?php
declare(strict_types=1);
// Tests du squelette (lecture seule, sur la base configurée) : php tests/run.php
// Ils s'appuient sur le jeu de données db/seed.sql : adaptez-les quand vous faites évoluer l'application.
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\{Application, Request, Session};

Session::demarrer();
$ok = 0; $ko = 0;
function verifier(string $nom, bool $c, string $detail = ''): void
{
    global $ok, $ko;
    $c ? $ok++ : $ko++;
    echo ($c ? 'OK  ' : 'KO  ') . $nom . ($c ? '' : "  -> $detail") . "\n";
}
function appel(string $chemin): App\Core\Response
{
    return (new Application(new Request('GET', $chemin, '')))->traiter();
}

$r = appel('/');
verifier('GET / -> 200', $r->statut() === 200);
verifier('la liste contient 12 événements publiés (seed)', substr_count($r->corps(), 'class="card h-100"') === 12, (string) substr_count($r->corps(), 'class="card h-100"'));
verifier('brouillon et événement annulé absents de la liste', !str_contains($r->corps(), 'Conférence en préparation') && !str_contains($r->corps(), 'Atelier annulé'));
verifier('ordre chronologique (le plus ancien d\'abord)', strpos($r->corps(), 'Atelier Git') < strpos($r->corps(), 'Hackathon'));
verifier('catégorie affichée', str_contains($r->corps(), 'Conférence'));
verifier('apostrophe échappée (« L\'IA »)', str_contains($r->corps(), 'L&#039;IA générative'));

$r = appel('/evenements/12');
verifier('détail 200', $r->statut() === 200 && str_contains($r->corps(), 'Atelier Alpine.js'));
verifier('événement complet signalé', str_contains($r->corps(), 'Complet') && str_contains($r->corps(), '2 inscrits sur 2 places'));
$r = appel('/evenements/3');
verifier('inscrits comptés par la requête (détail)', str_contains($r->corps(), '2 inscrits sur 100 places'));
verifier('brouillon (id 13) -> 404', appel('/evenements/13')->statut() === 404);
verifier('annulé (id 14) -> 404', appel('/evenements/14')->statut() === 404);
verifier('inexistant -> 404 avec gabarit', appel('/evenements/999')->statut() === 404 && str_contains(appel('/evenements/999')->corps(), 'navbar'));
verifier('route inconnue -> 404', appel('/admin')->statut() === 404);

echo "\n$ok OK, $ko KO\n";
exit($ko === 0 ? 0 : 1);
