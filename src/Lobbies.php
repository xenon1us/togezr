<?php
declare(strict_types=1);

namespace Sbor;

use PDO;

final class Lobbies
{
    public function __construct(private PDO $db)
    {
    }

    private function query(string $sql, array $params): \PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    public function forMember(int $user): array
    {
        return $this->query(
            'SELECT l.*, u.display_name AS owner_name,
                 (SELECT count(*) FROM members m WHERE m.lobby_id = l.id) AS member_count
             FROM lobbies l JOIN users u ON u.id = l.owner_id JOIN members m ON m.lobby_id = l.id
             WHERE m.user_id = ? ORDER BY l.closed_at IS NOT NULL, l.id DESC',
            [$user]
        )->fetchAll();
    }

    public function details(int $user, int $id): ?array
    {
        $lobby = $this->query(
            'SELECT l.*, u.display_name AS owner_name FROM lobbies l
             JOIN users u ON u.id = l.owner_id JOIN members m ON m.lobby_id = l.id
             WHERE l.id = ? AND m.user_id = ?',
            [$id, $user]
        )->fetch();
        if (!$lobby) {
            return null;
        }
        $lobby['members'] = $this->query(
            'SELECT u.id, u.username, u.display_name FROM members m JOIN users u ON u.id = m.user_id
             WHERE m.lobby_id = ? ORDER BY u.id != ?, u.username',
            [$id, $lobby['owner_id']]
        )->fetchAll();
        $lobby['is_owner'] = (int) $lobby['owner_id'] === $user;
        return $lobby;
    }

    public function create(int $user, string $title, int $capacity): int
    {
        $title = trim($title);
        if (!mb_check_encoding($title, 'UTF-8') || mb_strlen($title) < 1 || mb_strlen($title) > 60) {
            throw new RuleViolation('Введите название от 1 до 60 символов.');
        }
        if ($capacity < 2 || $capacity > 8) {
            throw new RuleViolation('Укажите от 2 до 8 мест, включая место владельца.');
        }
        return Database::write($this->db, function () use ($user, $title, $capacity): int {
            $this->query('INSERT INTO lobbies (owner_id, name, capacity) VALUES (?, ?, ?)', [$user, $title, $capacity]);
            $id = (int) $this->db->lastInsertId();
            $this->query('INSERT INTO members (lobby_id, user_id) VALUES (?, ?)', [$id, $user]);
            return $id;
        });
    }

}
