<?php
declare(strict_types=1);

namespace Togezr;

use RuntimeException;

final class RuleViolation extends RuntimeException
{
}

function beginSession(): void
{
    session_name('togezr_session');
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

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function checkCsrf(): void
{
    if (!hash_equals(csrfToken(), field($_POST, 'csrf'))) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Форма устарела. Обновите страницу и попробуйте снова.');
    }
}

function flash(string $message, string $kind = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'kind' => $kind];
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render(string $view, array $data = [], int $status = 200): void
{
    http_response_code($status);
    if (isset($data['liveInvitations']) && ($_SERVER['HTTP_X_TOGEZR_UPDATE'] ?? '') === '1') {
        header('Content-Type: application/json; charset=utf-8');
        extract($data, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../views/' . $view . '.php';
        $fragment = ob_get_clean();
        echo json_encode(['invitations' => $liveInvitations, 'html' => $fragment], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        return;
    }
    header('Content-Type: text/html; charset=utf-8');
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../views/layout.php';
}

function csrfInput(): void
{
    echo '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}
