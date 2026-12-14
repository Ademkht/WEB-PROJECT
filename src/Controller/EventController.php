<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Config;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Response;
use App\Model\EventRepository;
use App\Core\Session;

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
        $event = (new EventRepository())->parId((int) $id)
            ?? throw new HttpException(404, 'Cet événement n\'existe pas.');

        return $this->afficher('evenements/detail.html.twig', ['event' => $event]);
    }


    
}
