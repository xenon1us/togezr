<?php
declare(strict_types=1);

namespace Sbor;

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
        $db = new PDO('sqlite:' . $dir . '/sbor.sqlite', options: [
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
                foreach (['alice' => ['Алиса', 'alice-demo'], 'bob' => ['Боб', 'bob-demo']] as $username => [$name, $password]) {
                    $insert->execute([$username, $name, password_hash($password, PASSWORD_DEFAULT)]);
                }
                $db->exec('PRAGMA user_version = 1');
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
