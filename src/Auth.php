<?php
declare(strict_types=1);

namespace Togezr;

use PDO;

final class Auth
{
    public function __construct(private PDO $db)
    {
    }

    public function currentUser(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        $query = $this->db->prepare('SELECT id, username, display_name FROM users WHERE id = ?');
        $query->execute([$_SESSION['user_id']]);
        return $query->fetch() ?: null;
    }

    public function login(string $username, string $password): bool
    {
        if (strlen($username) > 40 || strlen($password) > 128) {
            return false;
        }
        $query = $this->db->prepare('SELECT id, password_hash FROM users WHERE username = ?');
        $query->execute([strtolower(trim($username))]);
        $user = $query->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION = ['user_id' => (int) $user['id']];
        return true;
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}
