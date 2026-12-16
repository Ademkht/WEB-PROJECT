<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Database;
use PDO;

final class RegistrationRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }


    /**
     * Vérifie si un étudiant est déjà inscrit à un événement
     */
    public function estInscrit(int $userId, int $eventId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM registrations
             WHERE user_id = :user_id AND event_id = :event_id
             LIMIT 1'
        );
        $stmt->execute([
            'user_id'  => $userId,
            'event_id' => $eventId,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Inscrit un étudiant dans une transaction en vérifiant l'événement, l'unicité et la capacité
     * Retourne false si déjà inscrit ou complet, ou lève une exception si l'événement n'est pas éligible.
     */
    public function inscrireSiPossible(int $userId, int $eventId): bool
    {
        $this->pdo->beginTransaction();

        try {
            $stmtEvent = $this->pdo->prepare(
                'SELECT id, statut, capacite, date_debut
                 FROM events
                 WHERE id = :id
                 FOR UPDATE'
            );
            $stmtEvent->execute(['id' => $eventId]);
            $event = $stmtEvent->fetch();

            if ($event === false) {
                throw new \RuntimeException('Événement introuvable.');
            }

            if ((string) $event['statut'] !== 'publie') {
                throw new \DomainException('Inscription impossible : événement non publié ou annulé.');
            }

            $maintenant = new \DateTimeImmutable();
            $debut = new \DateTimeImmutable((string) $event['date_debut']);
            if ($debut <= $maintenant) {
                throw new \DomainException('Inscription impossible : l\'événement a déjà commencé.');
            }

            if ($this->estInscrit($userId, $eventId)) {
                $this->pdo->rollBack();

                return false;
            }

            $stmtCount = $this->pdo->prepare(
                'SELECT COUNT(*)
                 FROM registrations
                 WHERE event_id = :event_id'
            );
            $stmtCount->execute(['event_id' => $eventId]);
            $inscrits = (int) $stmtCount->fetchColumn();

            if ($inscrits >= (int) $event['capacite']) {
                $this->pdo->rollBack();

                return false;
            }

            $stmtInsert = $this->pdo->prepare(
                'INSERT INTO registrations (user_id, event_id)
                 VALUES (:user_id, :event_id)'
            );
            $stmtInsert->execute([
                'user_id'  => $userId,
                'event_id' => $eventId,
            ]);

            $this->pdo->commit();

            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Supprime l'inscription d'un étudiant à un événement et retourne true si une ligne a été supprimée.
     */
    public function desinscrire(int $userId, int $eventId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM registrations
             WHERE user_id = :user_id AND event_id = :event_id'
        );
        $stmt->execute([
            'user_id'  => $userId,
            'event_id' => $eventId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Récupère les inscriptions d'un étudiant avec les infos de l'événement et de la catégorie
     *
     * @return list<array<string, mixed>>
     */
    public function parUtilisateur(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.id AS inscription_id,
                    r.created_at AS date_inscription,
                    e.id AS event_id,
                    e.titre,
                    e.description,
                    e.lieu,
                    e.date_debut,
                    e.date_fin,
                    e.capacite,
                    e.statut,
                    c.nom AS categorie
             FROM registrations r
             INNER JOIN events e ON e.id = r.event_id
             INNER JOIN categories c ON c.id = e.categorie_id
             WHERE r.user_id = :user_id
             ORDER BY e.date_debut DESC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }
    
}
?>