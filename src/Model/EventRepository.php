<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Database;
use PDO;

/** Accès aux données des événements : le seul endroit où l'on écrit du SQL pour cette entité. */
final class EventRepository
{
    private const SELECT = 'SELECT e.*, c.nom AS categorie,
                                   (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id) AS inscrits
                            FROM events e JOIN categories c ON c.id = e.categorie_id';

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }

    /**
     * Événements publiés, du plus proche au plus lointain.
     * TODO (étudiants) : pagination, filtre par catégorie, recherche — ajoutez des paramètres ici.
     *
     * @return list<Event>
     */
    public function publies(): array
    {
        $stmt = $this->pdo->query(self::SELECT . " WHERE e.statut = 'publie' ORDER BY e.date_debut");

        return array_map(Event::depuisLigne(...), $stmt->fetchAll());
    }

    public function parId(int $id): ?Event
    {
        $stmt = $this->pdo->prepare(self::SELECT . " WHERE e.id = :id AND e.statut = 'publie'");
        $stmt->execute(['id' => $id]);
        $ligne = $stmt->fetch();

        return $ligne === false ? null : Event::depuisLigne($ligne);
    }
}
