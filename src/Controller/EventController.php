<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Response;
use App\Model\EventRepository;

final class EventController extends Controller
{
    public function index(): Response
    {
        return $this->afficher('evenements/liste.html.twig', ['events' => (new EventRepository())->publies()]);
    }

    public function show(string $id): Response
    {
        $event = (new EventRepository())->parId((int) $id)
            ?? throw new HttpException(404, 'Cet événement n\'existe pas.');

        return $this->afficher('evenements/detail.html.twig', ['event' => $event]);
    }
}
