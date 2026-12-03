<?php
declare(strict_types=1);

namespace Sbor;

use RuntimeException;

final class RuleViolation extends RuntimeException
{
}

function beginSession(): void
{
    session_name('sbor_session');
    session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}

function field(array $values, string $key): string
{
    return is_string($values[$key] ?? null) ? $values[$key] : '';
}

function positiveId(array $values, string $key): int
{
    $id = filter_var(field($values, $key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        throw new RuleViolation('Некорректный идентификатор.');
    }
    return $id;
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

