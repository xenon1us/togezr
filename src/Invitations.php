<?php
declare(strict_types=1);

namespace Togezr;

use PDO;

final class Invitations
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

    public function inbox(int $user): array
    {
        return $this->query(
            "SELECT i.id, i.lobby_id, l.name, u.display_name AS owner_name, i.expires_at,
                 CASE WHEN i.status = 'pending' AND i.expires_at <= CURRENT_TIMESTAMP THEN 'expired' ELSE i.status END AS status
             FROM invitations i JOIN lobbies l ON l.id = i.lobby_id JOIN users u ON u.id = l.owner_id
             WHERE i.invitee_id = ? AND i.hidden_at IS NULL ORDER BY status != 'pending', i.id DESC",
            [$user]
        )->fetchAll();
    }

    public function pendingNotifications(int $user): array
    {
        return $this->query(
            "SELECT i.id, l.name, u.display_name AS sender, l.capacity,
                    (SELECT count(*) FROM members m WHERE m.lobby_id = l.id) AS member_count
             FROM invitations i JOIN lobbies l ON l.id = i.lobby_id JOIN users u ON u.id = l.owner_id
             WHERE i.invitee_id = ? AND i.status = 'pending' AND i.expires_at > CURRENT_TIMESTAMP
               AND l.closed_at IS NULL ORDER BY i.id",
            [$user]
        )->fetchAll();
    }

    public function deleteFromHistory(int $user, int $id): void
    {
        $statement = $this->query(
            "UPDATE invitations SET hidden_at = CURRENT_TIMESTAMP WHERE id = ? AND invitee_id = ?
             AND hidden_at IS NULL AND (status != 'pending' OR expires_at <= CURRENT_TIMESTAMP)",
            [$id, $user]
        );
        if ($statement->rowCount() !== 1) {
            throw new RuleViolation('Это приглашение нельзя удалить из истории.');
        }
    }

    public function inviteOptions(int $owner, int $lobby): array
    {
        return $this->query(
            "SELECT u.id, u.username, u.display_name,
                    EXISTS (SELECT 1 FROM invitations i WHERE i.lobby_id = ? AND i.invitee_id = u.id
                            AND i.status = 'pending' AND i.expires_at > CURRENT_TIMESTAMP) AS is_invited
             FROM friendships f JOIN users u ON u.id = CASE WHEN f.low_user_id = ? THEN f.high_user_id ELSE f.low_user_id END
             WHERE (f.low_user_id = ? OR f.high_user_id = ?) AND f.status = 'accepted'
               AND NOT EXISTS (SELECT 1 FROM members m WHERE m.lobby_id = ? AND m.user_id = u.id)
             ORDER BY u.username",
            [$lobby, $owner, $owner, $owner, $lobby]
        )->fetchAll();
    }

    public function send(int $owner, int $lobbyId, int $invitee): void
    {
        Database::write($this->db, function () use ($owner, $lobbyId, $invitee): void {
            $lobby = $this->openLobby($lobbyId);
            if ((int) $lobby['owner_id'] !== $owner) {
                throw new RuleViolation('Приглашать может только владелец лобби.');
            }
            $this->requireSpace($lobby);
            $options = array_column($this->inviteOptions($owner, $lobbyId), 'is_invited', 'id');
            if (!array_key_exists($invitee, $options) || (int) $options[$invitee] === 1) {
                throw new RuleViolation('Друг уже приглашён, участвует в лобби или недоступен.');
            }
            $this->query(
                "UPDATE invitations SET status = 'revoked' WHERE lobby_id = ? AND invitee_id = ?
                 AND status = 'pending' AND expires_at <= CURRENT_TIMESTAMP",
                [$lobbyId, $invitee]
            );
            $this->query("INSERT INTO invitations (lobby_id, invitee_id, status) VALUES (?, ?, 'pending')", [$lobbyId, $invitee]);
        });
    }

    public function respond(int $user, int $id, bool $accept): int
    {
        return Database::write($this->db, function () use ($user, $id, $accept): int {
            $invite = $this->query(
                "SELECT lobby_id FROM invitations WHERE id = ? AND invitee_id = ?
                 AND status = 'pending' AND expires_at > CURRENT_TIMESTAMP",
                [$id, $user]
            )->fetch();
            if (!$invite) {
                throw new RuleViolation('Приглашение больше недоступно.');
            }
            $lobbyId = (int) $invite['lobby_id'];
            if ($accept) {
                $lobby = $this->openLobby($lobbyId);
                $this->requireSpace($lobby);
                $this->query('INSERT INTO members (lobby_id, user_id) VALUES (?, ?)', [$lobbyId, $user]);
            }
            $this->query('UPDATE invitations SET status = ? WHERE id = ?', [$accept ? 'accepted' : 'declined', $id]);
            return $lobbyId;
        });
    }

    private function openLobby(int $lobbyId): array
    {
        $lobby = $this->query(
            'SELECT l.*, (SELECT count(*) FROM members m WHERE m.lobby_id = l.id) AS member_count
             FROM lobbies l WHERE l.id = ? AND l.closed_at IS NULL',
            [$lobbyId]
        )->fetch();
        if (!$lobby) {
            throw new RuleViolation('Открытое лобби не найдено.');
        }
        return $lobby;
    }

    private function requireSpace(array $lobby): void
    {
        if ((int) $lobby['member_count'] >= (int) $lobby['capacity']) {
            throw new RuleViolation('В лобби больше нет свободных мест.');
        }
    }
}
