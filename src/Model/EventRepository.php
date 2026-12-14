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
     * Liste des catégories disponibles, triées par nom.
     *
     * @return list<array{id: int, nom: string}>
     */
    public function categories(): array
    {
        $stmt = $this->pdo->query('SELECT id, nom FROM categories ORDER BY nom');

        return $stmt->fetchAll();
    }

    /**
     * Événements publiés, du plus proche au plus lointain.
     * TODO (étudiants) : pagination, filtre par catégorie, recherche — ajoutez des paramètres ici.
     *
     * @return list<Event>
     */
    public function publies(?int $categorieId = null): array
    {
        $sql = self::SELECT . " WHERE e.statut = 'publie'";
        $params = [];

        if ($categorieId !== null) {
            $sql .= ' AND e.categorie_id = :categorie_id';
            $params['categorie_id'] = $categorieId;
        }

        $sql .= ' ORDER BY e.date_debut';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);    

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
