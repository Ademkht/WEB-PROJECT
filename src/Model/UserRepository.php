<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Database;
use PDO;

final class UserRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }

    /** @return array<string, mixed>|null */
    public function parEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        $ligne = $stmt->fetch();

        return $ligne === false ? null : $ligne;
    }

    public function emailExiste(string $email): bool
    {
        return $this->parEmail($email) !== null;
    }

    public function creer(string $nom, string $email, string $motDePasseClair): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (nom, email, password_hash, role) VALUES (:nom, :email, :password_hash, :role)'
        );
        $stmt->execute([
            'nom'           => trim($nom),
            'email'         => mb_strtolower(trim($email)),
            'password_hash' => password_hash($motDePasseClair, PASSWORD_DEFAULT),
            'role'          => 'student',
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
?>