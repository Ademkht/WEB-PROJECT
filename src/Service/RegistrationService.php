<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Logger;
use App\Model\Event;
use App\Model\EventRepository;
use App\Model\RegistrationRepository;

final class RegistrationService
{
    private RegistrationRepository $inscriptions;
    private EventRepository $evenements;

    public function __construct(
        ?RegistrationRepository $inscriptions = null,
        ?EventRepository $evenements = null,
    ) {
        $this->inscriptions = $inscriptions ?? new RegistrationRepository();
        $this->evenements = $evenements ?? new EventRepository();
    }

    /**
     * Inscrit un étudiant à un événement en appliquant RG-01 à RG-04 et RG-10.
     *
     * @param array<string, mixed>|null $utilisateur Session utilisateur courante
     * @throws \DomainException Si une règle métier refuse l'inscription
     * @throws \RuntimeException Si l'événement est introuvable ou en cas d'erreur technique
     */
    public function inscrire(?array $utilisateur, int $eventId): void
    {
        $this->verifierRoleEtudiant($utilisateur, $eventId, 'inscription');
        $userId = (int) $utilisateur['id'];

        $evenement = $this->evenements->parId($eventId);
        if ($evenement === null) {
            Logger::getInstance()->warning('Tentative d\'inscription à un événement inexistant ou non publié', [
                'user_id'  => $userId,
                'event_id' => $eventId,
            ]);
            throw new \DomainException('Cet événement est introuvable ou indisponible.');
        }

        if ($evenement->statut !== 'publie') {
            Logger::getInstance()->warning('Tentative d\'inscription à un événement non publié ou annulé', [
                'user_id'  => $userId,
                'event_id' => $eventId,
                'statut'   => $evenement->statut,
            ]);
            throw new \DomainException('L\'inscription n\'est pas ouverte pour cet événement.');
        }

        $maintenant = new \DateTimeImmutable();
        if ($evenement->debut <= $maintenant) {
            Logger::getInstance()->warning('Tentative d\'inscription à un événement déjà commencé', [
                'user_id'  => $userId,
                'event_id' => $eventId,
            ]);
            throw new \DomainException('L\'événement a déjà commencé, les inscriptions sont closes.');
        }

        if ($this->inscriptions->estInscrit($userId, $eventId)) {
            Logger::getInstance()->warning('Tentative de double inscription à un événement', [
                'user_id'  => $userId,
                'event_id' => $eventId,
            ]);
            throw new \DomainException('Vous êtes déjà inscrit à cet événement.');
        }

        if ($evenement->estComplet()) {
            Logger::getInstance()->warning('Tentative d\'inscription à un événement complet', [
                'user_id'  => $userId,
                'event_id' => $eventId,
            ]);
            throw new \DomainException('Cet événement est complet.');
        }

        try {
            $inscrit = $this->inscriptions->inscrireSiPossible($userId, $eventId);
        } catch (\Throwable $e) {
            Logger::getInstance()->error('Erreur lors de l\'inscription à un événement', [
                'user_id'  => $userId,
                'event_id' => $eventId,
                'erreur'   => $e->getMessage(),
            ]);
            throw new \RuntimeException('Impossible d\'enregistrer l\'inscription pour le moment.', 0, $e);
        }

        if (!$inscrit) {
            Logger::getInstance()->warning('Inscription refusée lors de la transaction (complet ou déjà inscrit)', [
                'user_id'  => $userId,
                'event_id' => $eventId,
            ]);
            throw new \DomainException('Aucune place disponible ou vous êtes déjà inscrit à cet événement.');
        }

        Logger::getInstance()->info('Inscription à un événement validée', [
            'user_id'  => $userId,
            'event_id' => $eventId,
        ]);
    }

    /**
     * Désinscrit un étudiant d'un événement
     *
     * @param array<string, mixed>|null $utilisateur Session utilisateur courante
     * @throws \DomainException Si la désinscription n'est pas autorisée ou impossible
     */
    public function desinscrire(?array $utilisateur, int $eventId): void
    {
        $this->verifierRoleEtudiant($utilisateur, $eventId, 'desinscription');
        $userId = (int) $utilisateur['id'];

        $evenement = $this->evenements->parId($eventId);
        if ($evenement !== null && $evenement->debut <= new \DateTimeImmutable()) {
            Logger::getInstance()->warning('Tentative de désinscription après le début de l\'événement', [
                'user_id'  => $userId,
                'event_id' => $eventId,
            ]);
            throw new \DomainException('La désinscription n\'est plus possible une fois l\'événement commencé.');
        }

        try {
            $supprime = $this->inscriptions->desinscrire($userId, $eventId);
        } catch (\Throwable $e) {
            Logger::getInstance()->error('Erreur lors de la désinscription à un événement', [
                'user_id'  => $userId,
                'event_id' => $eventId,
                'erreur'   => $e->getMessage(),
            ]);
            throw new \RuntimeException('Impossible d\'annuler l\'inscription pour le moment.', 0, $e);
        }

        if (!$supprime) {
            Logger::getInstance()->warning('Tentative de désinscription sans inscription active', [
                'user_id'  => $userId,
                'event_id' => $eventId,
            ]);
            throw new \DomainException('Vous n\'êtes pas inscrit à cet événement.');
        }

        Logger::getInstance()->info('Désinscription d\'un événement validée', [
            'user_id'  => $userId,
            'event_id' => $eventId,
        ]);
    }

    /**
     * Sépare les inscriptions d'un étudiant en événements "à venir" et "passés"
     *
     * @return array{
     *     a_venir: list<array<string, mixed>>,
     *     passees: list<array<string, mixed>>
     * }
     */
    public function listerPourEtudiant(int $userId): array
    {
        $lignes = $this->inscriptions->parUtilisateur($userId);
        $maintenant = new \DateTimeImmutable();

        $aVenir = [];
        $passees = [];

        foreach ($lignes as $ligne) {
            $fin = new \DateTimeImmutable((string) $ligne['date_fin']);
            $debut = new \DateTimeImmutable((string) $ligne['date_debut']);
            $estAnnule = ((string) $ligne['statut']) === 'annule';
            $estTermine = $fin < $maintenant;
            $peutSeDesinscrire = !$estAnnule && $debut > $maintenant;
            $certificatDisponible = !$estAnnule && $estTermine;

            $enrichie = $ligne + [
                'debut_dt'              => $debut,
                'fin_dt'                => $fin,
                'est_annule'            => $estAnnule,
                'est_termine'           => $estTermine,
                'peut_se_desinscrire'   => $peutSeDesinscrire,
                'certificat_disponible' => $certificatDisponible,
            ];

            if ($estTermine) {
                $passees[] = $enrichie;
            } else {
                $aVenir[] = $enrichie;
            }
        }

        return [
            'a_venir' => $aVenir,
            'passees' => $passees,
        ];
    }

    /**
     * @param array<string, mixed>|null $utilisateur
     */
    private function verifierRoleEtudiant(?array $utilisateur, int $eventId, string $action): void
    {
        $role = $utilisateur['role'] ?? null;
        $userId = isset($utilisateur['id']) ? (int) $utilisateur['id'] : null;

        if ($userId === null || $role !== 'student') {
            Logger::getInstance()->warning('Accès refusé sur action réservée aux étudiants', [
                'action'   => $action,
                'user_id'  => $userId,
                'role'     => $role,
                'event_id' => $eventId,
            ]);
            throw new \DomainException('Seuls les étudiants connectés peuvent effectuer cette action.');
        }
    }
}