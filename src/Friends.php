<?php
declare(strict_types=1);

namespace Sbor;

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
                   ON f.low_user_id = min(u.id, ?) AND f.high_user_id = max(u.id, ?)
                 WHERE u.id != ? AND instr(u.username, ?) > 0
                 ORDER BY u.username LIMIT 20",
                [$user, $user, $user, strtolower($search)]
            )->fetchAll();
        }

        return $groups;
    }

}
