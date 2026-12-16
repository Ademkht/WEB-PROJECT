<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Response;
use App\Core\Session;
use App\Service\RegistrationService;

final class RegistrationController extends Controller
{
    public function create(string $id): Response
    {
        Csrf::exiger($this->requete);

        $eventId = $this->parseEventId($id);
        $user = Session::get('user');

        if (!is_array($user)) {
            $this->flash('warning', 'Connectez-vous avec un compte étudiant pour vous inscrire.');

            return $this->rediriger('login');
        }

        try {
            (new RegistrationService())->inscrire($user, $eventId);
            $this->flash('success', 'Votre inscription à l\'événement est confirmée.');
        } catch (\DomainException $e) {
            $this->flash('danger', $e->getMessage());
        } catch (\Throwable) {
            $this->flash('danger', 'Une erreur est survenue lors de l\'inscription.');
        }

        return $this->rediriger('event_detail', ['id' => $eventId]);
    }

    public function delete(string $id): Response
    {
        Csrf::exiger($this->requete);

        $eventId = $this->parseEventId($id);
        $user = Session::get('user');

        if (!is_array($user)) {
            $this->flash('warning', 'Connectez-vous pour gérer vos inscriptions.');

            return $this->rediriger('login');
        }

        try {
            (new RegistrationService())->desinscrire($user, $eventId);
            $this->flash('success', 'Votre désinscription a bien été prise en compte.');
        } catch (\DomainException $e) {
            $this->flash('danger', $e->getMessage());
        } catch (\Throwable) {
            $this->flash('danger', 'Une erreur est survenue lors de la désinscription.');
        }

        return $this->rediriger('event_detail', ['id' => $eventId]);
    }

    public function index(): Response
    {
        $user = Session::get('user');

        if (!is_array($user)) {
            $this->flash('warning', 'Connectez-vous pour consulter vos inscriptions.');

            return $this->rediriger('login');
        }

        if (($user['role'] ?? null) !== 'student') {
            throw new HttpException(403, 'Accès réservé aux étudiants.');
        }

        $inscriptions = (new RegistrationService())->listerPourEtudiant((int) $user['id']);

        return $this->afficher('inscriptions/liste.html.twig', [
            'user'    => $user,
            'a_venir' => $inscriptions['a_venir'],
            'passees' => $inscriptions['passees'],
        ]);
    }

    private function parseEventId(string $id): int
    {
        $valide = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($valide === false) {
            throw new HttpException(404, 'Événement introuvable.');
        }

        return (int) $valide;
    }
}
?>