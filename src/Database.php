<?php
declare(strict_types=1);

namespace Togezr;

use PDO;
use RuntimeException;
use Throwable;

final class Database
{
    public static function connect(string $dir): PDO
    {
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create application data directory.');
        }
        $dbFile = $dir . '/togezr.sqlite';
        $previousFile = $dir . '/sbor.sqlite';
        if (!is_file($dbFile) && is_file($previousFile) && !rename($previousFile, $dbFile)) {
            throw new RuntimeException('Cannot move the previous SQLite database. Stop the old server first.');
        }
        $db = new PDO('sqlite:' . $dbFile, options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 5000');

        if ((int) $db->query('PRAGMA user_version')->fetchColumn() === 0) {
            self::write($db, function () use ($db): void {
                if ((int) $db->query('PRAGMA user_version')->fetchColumn() !== 0) {
                    return;
                }
                $db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
                $insert = $db->prepare('INSERT OR IGNORE INTO users (username, display_name, password_hash) VALUES (?, ?, ?)');
                foreach (['player' => ['Player', 'player-demo'], 'gamer' => ['Gamer', 'gamer-demo']] as $username => [$name, $password]) {
                    $insert->execute([$username, $name, password_hash($password, PASSWORD_DEFAULT)]);
                }
                $db->exec('PRAGMA user_version = 2');
            });
        }
        if ((int) $db->query('PRAGMA user_version')->fetchColumn() < 2) {
            self::write($db, function () use ($db): void {
                if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 2) {
                    return;
                }
                $rename = $db->prepare('UPDATE users SET username = ?, display_name = ?, password_hash = ? WHERE username = ?');
                $rename->execute(['player', 'Player', password_hash('player-demo', PASSWORD_DEFAULT), 'alice']);
                $rename->execute(['gamer', 'Gamer', password_hash('gamer-demo', PASSWORD_DEFAULT), 'bob']);
                $db->exec('PRAGMA user_version = 2');
            });
        }
        if ((int) $db->query('PRAGMA user_version')->fetchColumn() < 3) {
            self::write($db, function () use ($db): void {
                if ((int) $db->query('PRAGMA user_version')->fetchColumn() < 3) {
                    $db->exec(file_get_contents(__DIR__ . '/../database/user_lobby_history.sql'));
                    $db->exec('PRAGMA user_version = 3');
                }
            });
        }
        if ((int) $db->query('PRAGMA user_version')->fetchColumn() < 4) {
            self::write($db, function () use ($db): void {
                if ((int) $db->query('PRAGMA user_version')->fetchColumn() < 4) {
                    $db->exec('ALTER TABLE invitations ADD COLUMN hidden_at TEXT DEFAULT NULL');
                    $db->exec('PRAGMA user_version = 4');
                }
            });
        }
        if ((int) $db->query('PRAGMA user_version')->fetchColumn() < 5) {
            self::write($db, function () use ($db): void {
                if ((int) $db->query('PRAGMA user_version')->fetchColumn() >= 5) {
                    return;
                }
                $db->exec("UPDATE users SET display_name = 'Player' WHERE username = 'player'");
                $db->exec("UPDATE users SET display_name = 'Gamer' WHERE username = 'gamer'");
                $db->exec('PRAGMA user_version = 5');
            });
        }
        return $db;
    }

    public static function write(PDO $db, callable $work): mixed
    {
        $db->exec('BEGIN IMMEDIATE');
        try {
            $result = $work();
            $db->exec('COMMIT');
            return $result;
        } catch (Throwable $error) {
            $db->exec('ROLLBACK');
            throw $error;
        }
    }
}
