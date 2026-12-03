<?php
declare(strict_types=1);

namespace Togezr;

use PDO;

final class Friends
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

    public function page(int $user, string $search): array
    {
        $contacts = $this->query(
            'SELECT u.id, u.username, u.display_name, f.status, f.requested_by
             FROM friendships f JOIN users u ON u.id = CASE WHEN f.low_user_id = ? THEN f.high_user_id ELSE f.low_user_id END
             WHERE (f.low_user_id = ? OR f.high_user_id = ?) AND f.status != ?
             ORDER BY u.username',
            [$user, $user, $user, 'declined']
        )->fetchAll();

        $groups = ['friends' => [], 'incoming' => [], 'outgoing' => [], 'matches' => []];
        foreach ($contacts as $contact) {
            $group = match (true) {
                $contact['status'] === 'accepted' => 'friends',
                (int) $contact['requested_by'] === $user => 'outgoing',
                default => 'incoming',
            };
            $groups[$group][] = $contact;
        }

        if ($search !== '') {
            $groups['matches'] = $this->query(
                "SELECT u.id, u.username, u.display_name,
                    CASE WHEN f.status = 'declined' THEN NULL ELSE f.status END AS status
                 FROM users u LEFT JOIN friendships f
                   ON f.low_user_id = min(u.id, CAST(? AS INTEGER)) AND f.high_user_id = max(u.id, CAST(? AS INTEGER))
                 WHERE u.id != ? AND instr(u.username, ?) > 0
                 ORDER BY u.username LIMIT 20",
                [$user, $user, $user, strtolower($search)]
            )->fetchAll();
        }

        return $groups;
    }

    public function send(int $user, int $other): void
    {
        if ($user === $other) {
            throw new RuleViolation('Нельзя отправить заявку самому себе.');
        }
        if (!$this->query('SELECT 1 FROM users WHERE id = ?', [$other])->fetchColumn()) {
            throw new RuleViolation('Пользователь не найден.');
        }

        $statement = $this->query(
            "INSERT INTO friendships (low_user_id, high_user_id, requested_by, status)
             VALUES (?, ?, ?, 'pending')
             ON CONFLICT (low_user_id, high_user_id) DO UPDATE SET requested_by = excluded.requested_by, status = 'pending'
             WHERE friendships.status = 'declined'",
            [min($user, $other), max($user, $other), $user]
        );
        if ($statement->rowCount() !== 1) {
            throw new RuleViolation('Заявка уже существует или вы уже друзья.');
        }
    }

    public function respond(int $user, int $other, bool $accept): void
    {
        $statement = $this->query(
            "UPDATE friendships SET status = ? WHERE low_user_id = ? AND high_user_id = ?
             AND requested_by = ? AND status = 'pending'",
            [$accept ? 'accepted' : 'declined', min($user, $other), max($user, $other), $other]
        );
        if ($statement->rowCount() !== 1) {
            throw new RuleViolation('Входящая заявка недоступна.');
        }
    }

    public function remove(int $user, int $other): void
    {
        Database::write($this->db, function () use ($user, $other): void {
            $removed = $this->query(
                "DELETE FROM friendships WHERE low_user_id = ? AND high_user_id = ? AND status = 'accepted'",
                [min($user, $other), max($user, $other)]
            );
            if ($removed->rowCount() !== 1) {
                throw new RuleViolation('Пользователя нет в вашем списке друзей.');
            }
            $this->query(
                "UPDATE invitations SET status = 'revoked' WHERE status = 'pending'
                  AND ((invitee_id = ? AND lobby_id IN (SELECT id FROM lobbies WHERE owner_id = ?))
                    OR (invitee_id = ? AND lobby_id IN (SELECT id FROM lobbies WHERE owner_id = ?)))",
                [$user, $other, $other, $user]
            );
        });
    }
}
