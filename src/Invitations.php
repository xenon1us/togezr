<?php
declare(strict_types=1);

namespace Sbor;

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
             WHERE i.invitee_id = ? ORDER BY status != 'pending', i.id DESC",
            [$user]
        )->fetchAll();
    }

    public function eligibleFriends(int $owner, int $lobby): array
    {
        return $this->query(
            "SELECT u.id, u.username, u.display_name
             FROM friendships f JOIN users u ON u.id = CASE WHEN f.low_user_id = ? THEN f.high_user_id ELSE f.low_user_id END
             WHERE (f.low_user_id = ? OR f.high_user_id = ?) AND f.status = 'accepted'
               AND NOT EXISTS (SELECT 1 FROM members m WHERE m.lobby_id = ? AND m.user_id = u.id)
               AND NOT EXISTS (SELECT 1 FROM invitations i WHERE i.lobby_id = ? AND i.invitee_id = u.id
                               AND i.status = 'pending' AND i.expires_at > CURRENT_TIMESTAMP)
             ORDER BY u.username",
            [$owner, $owner, $owner, $lobby, $lobby]
        )->fetchAll();
    }

}
