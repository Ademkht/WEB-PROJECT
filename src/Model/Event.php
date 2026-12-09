<?php
declare(strict_types=1);

namespace App\Model;

/** Entité : un événement. Lisible par Twig : {{ event.titre }}. */
final readonly class Event
{
    public function __construct(
        public int $id,
        public int $categorieId,
        public string $categorie,
        public string $titre,
        public string $description,
        public string $lieu,
        public \DateTimeImmutable $debut,
        public \DateTimeImmutable $fin,
        public int $capacite,
        public string $statut,
        public int $inscrits,
    ) {
    }

    /** Twig : {{ event.placesRestantes }} appelle getPlacesRestantes(). */
    public function getPlacesRestantes(): int
    {
        return max(0, $this->capacite - $this->inscrits);
    }

    public function estComplet(): bool
    {
        return $this->getPlacesRestantes() === 0;
    }

    public function estPasse(): bool
    {
        return $this->fin < new \DateTimeImmutable();
    }

    /** @param array<string, mixed> $l ligne SQL (avec categorie et inscrits calculés par la requête) */
    public static function depuisLigne(array $l): self
    {
        return new self(
            (int) $l['id'], (int) $l['categorie_id'], (string) $l['categorie'], (string) $l['titre'],
            (string) $l['description'], (string) $l['lieu'],
            new \DateTimeImmutable((string) $l['date_debut']), new \DateTimeImmutable((string) $l['date_fin']),
            (int) $l['capacite'], (string) $l['statut'], (int) $l['inscrits'],
        );
    }
}
