<?php
declare(strict_types=1);

namespace Togezr;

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
             WHERE m.user_id = ? AND NOT EXISTS (
                 SELECT 1 FROM lobby_history_hidden h WHERE h.lobby_id = l.id AND h.user_id = m.user_id
             ) ORDER BY l.closed_at IS NOT NULL, l.id DESC',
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
            'SELECT u.id, u.username, u.display_name, f.status AS friend_status, f.requested_by
             FROM members m JOIN users u ON u.id = m.user_id
             LEFT JOIN friendships f ON f.low_user_id = min(u.id, CAST(? AS INTEGER))
                                    AND f.high_user_id = max(u.id, CAST(? AS INTEGER))
             WHERE m.lobby_id = ? ORDER BY u.id != ?, u.username',
            [$user, $user, $id, $lobby['owner_id']]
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

    public function close(int $user, int $id): void
    {
        Database::write($this->db, function () use ($user, $id): void {
            $statement = $this->query(
                'UPDATE lobbies SET closed_at = CURRENT_TIMESTAMP WHERE id = ? AND owner_id = ? AND closed_at IS NULL',
                [$id, $user]
            );
            if ($statement->rowCount() !== 1) {
                throw new RuleViolation('Закрыть лобби может только его владелец, пока лобби открыто.');
            }
            $this->query("UPDATE invitations SET status = 'revoked' WHERE lobby_id = ? AND status = 'pending'", [$id]);
        });
    }

    public function forgetClosed(int $user, int $id): void
    {
        $statement = $this->query(
            'INSERT INTO lobby_history_hidden (lobby_id, user_id)
             SELECT l.id, m.user_id FROM lobbies l JOIN members m ON m.lobby_id = l.id
             WHERE l.id = ? AND m.user_id = ? AND l.closed_at IS NOT NULL
             ON CONFLICT DO NOTHING',
            [$id, $user]
        );
        if ($statement->rowCount() !== 1) {
            throw new RuleViolation('Эту сессию нельзя удалить из истории.');
        }
    }

    public function kick(int $owner, int $id, int $member): void
    {
        $statement = $this->query(
            'DELETE FROM members WHERE lobby_id = ? AND user_id = ? AND user_id != ?
             AND EXISTS (SELECT 1 FROM lobbies l WHERE l.id = members.lobby_id
                         AND l.owner_id = ? AND l.closed_at IS NULL)',
            [$id, $member, $owner, $owner]
        );
        if ($statement->rowCount() !== 1) {
            throw new RuleViolation('Исключить участника может только владелец открытого лобби.');
        }
    }

    public function leave(int $user, int $id): void
    {
        $statement = $this->query(
            'DELETE FROM members WHERE lobby_id = ? AND user_id = ?
             AND EXISTS (SELECT 1 FROM lobbies l WHERE l.id = members.lobby_id AND l.owner_id != ? AND l.closed_at IS NULL)',
            [$id, $user, $user]
        );
        if ($statement->rowCount() !== 1) {
            throw new RuleViolation('Вы не можете покинуть это лобби.');
        }
    }
}
