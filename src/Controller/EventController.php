<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Config;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Response;
use App\Model\EventRepository;
use App\Core\Session;
use App\Model\RegistrationRepository;

final class EventController extends Controller
{
    public function index(): Response
    {
        $repo = new EventRepository();

        $parPage = Config::get('evenements.par_page');

        $rawCategorie = $this->requete->query('categorie');
        $categorieId = null;
        if ($rawCategorie !== null && $rawCategorie !== '') {
            $valide = filter_var($rawCategorie, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($valide !== false) {
                $categorieId = (int) $valide;
            }
        }

        $categories = $repo->categories();
        $events = $repo->publies($categorieId);

        $rawPage = $this->requete->query('page', '1');
        $page = filter_var($rawPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page = $page !== false ? $page : 1;

        $totalEvents = count($events);
        $totalPages = max(1, (int) ceil($totalEvents / $parPage));

        if ($page > $totalPages) {
            $page = $totalPages;
        }

        return $this->afficher('evenements/liste.html.twig', [  'events' => $events,
                                                                'parPage' => $parPage,
                                                                'page'       => $page,
                                                                'totalPages' => $totalPages,
                                                                'categories'      => $categories,
                                                                'categorieActive' => $categorieId,
                                                                'user'            => Session::get('user')
        ]);
    }

    
    public function show(string $id): Response
    {
        $eventId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($eventId === false) {
            throw new HttpException(404, 'Cet événement n\'existe pas.');
        }

        $event = (new EventRepository())->parId((int) $eventId)
            ?? throw new HttpException(404, 'Cet événement n\'existe pas.');

        $user = Session::get('user');
        $estEtudiant = is_array($user) && ($user['role'] ?? null) === 'student';
        $estInscrit = false;

        if ($estEtudiant) {
            $estInscrit = (new RegistrationRepository())->estInscrit((int) $user['id'], $event->id);
        }

        $maintenant = new \DateTimeImmutable();
        $nonCommence = $event->debut > $maintenant;

        return $this->afficher('evenements/detail.html.twig', [
            'event'               => $event,
            'user'                => $user,
            'estEtudiant'         => $estEtudiant,
            'estInscrit'          => $estInscrit,
            'peutSinscrire'       => $estEtudiant && !$estInscrit && !$event->estComplet() && $nonCommence && $event->statut === 'publie',
            'peutSeDesinscrire'   => $estEtudiant && $estInscrit && $nonCommence,
        ]);
    }

    
}
