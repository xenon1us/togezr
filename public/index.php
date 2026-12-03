<?php
declare(strict_types=1);

use Togezr\Auth;
use Togezr\Friends;
use Togezr\Invitations;
use Togezr\Lobbies;
use Togezr\RuleViolation;
use function Togezr\{beginSession, checkCsrf, field, flash, positiveId, redirect, render};

require __DIR__ . '/../src/Http.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

try {
    require __DIR__ . '/../src/bootstrap.php';
    require __DIR__ . '/../src/Auth.php';
    require __DIR__ . '/../src/Friends.php';
    require __DIR__ . '/../src/Lobbies.php';
    require __DIR__ . '/../src/Invitations.php';

    beginSession();
    $auth = new Auth($database);
    $user = $auth->currentUser();
    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

    if ($method === 'POST') {
        checkCsrf();
    }
    if ($path === '/login') {
        if ($user !== null) {
            redirect('/friends');
        }
        if ($method === 'POST') {
            if ($auth->login(field($_POST, 'username'), field($_POST, 'password'))) {
                redirect('/friends');
            }
            flash('Проверьте имя пользователя и пароль.', 'error');
            redirect('/login');
        }
        render('login', ['title' => 'Вход', 'user' => null]);
        return;
    }
    if ($user === null) {
        redirect('/login');
    }

    $id = (int) $user['id'];
    $friends = new Friends($database);
    $lobbies = new Lobbies($database);
    $invites = new Invitations($database);
    $renderPage = static function (string $view, array $data = [], int $status = 200) use ($user, $invites, $id): void {
        render($view, $data + ['user' => $user, 'liveInvitations' => $invites->pendingNotifications($id)], $status);
    };

    if ($method === 'GET') {
        if ($path === '/') {
            redirect('/friends');
        }
        if ($path === '/friends') {
            $search = substr(trim(field($_GET, 'q')), 0, 40);
            $renderPage('friends', ['title' => 'Друзья', 'search' => $search] + $friends->page($id, $search));
            return;
        }
        if ($path === '/lobbies') {
            $renderPage('lobbies', ['title' => 'Мои лобби', 'lobbies' => $lobbies->forMember($id)]);
            return;
        }
        if ($path === '/lobby') {
            $lobbyId = filter_var(field($_GET, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $lobby = $lobbyId === false ? null : $lobbies->details($id, $lobbyId);
            if ($lobby !== null) {
                $inviteOptions = $lobby['is_owner'] && $lobby['closed_at'] === null
                    ? $invites->inviteOptions($id, (int) $lobby['id'])
                    : [];
                $renderPage('lobby', ['title' => $lobby['name'], 'lobby' => $lobby, 'inviteOptions' => $inviteOptions]);
                return;
            }
        }
        if ($path === '/invitations') {
            $renderPage('invitations', ['title' => 'Приглашения', 'invitations' => $invites->inbox($id)]);
            return;
        }
    }

    if ($method === 'POST') {
        $returnTo = '/friends';
        try {
            switch ($path) {
                case '/logout':
                    $auth->logout();
                    redirect('/login');
                case '/friends/send':
                    $fromLobby = filter_var(field($_POST, 'from_lobby'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($fromLobby !== false) {
                        $returnTo = '/lobby?id=' . $fromLobby;
                    }
                    $friends->send($id, positiveId($_POST, 'person'));
                    flash('Заявка отправлена.');
                    break;
                case '/friends/accept':
                case '/friends/decline':
                    $accept = $path === '/friends/accept';
                    $friends->respond($id, positiveId($_POST, 'person'), $accept);
                    flash($accept ? 'Заявка принята.' : 'Заявка отклонена.');
                    break;
                case '/friends/remove':
                    $friends->remove($id, positiveId($_POST, 'person'));
                    flash('Пользователь удалён из списка друзей.');
                    break;
                case '/lobbies/create':
                    $returnTo = '/lobbies';
                    $lobbyId = $lobbies->create($id, field($_POST, 'name'), positiveId($_POST, 'capacity'));
                    $returnTo = '/lobby?id=' . $lobbyId;
                    flash('Лобби создано.');
                    break;
                case '/lobbies/close':
                    $returnTo = '/lobbies';
                    $lobbyId = positiveId($_POST, 'lobby');
                    $returnTo = '/lobby?id=' . $lobbyId;
                    $lobbies->close($id, $lobbyId);
                    flash('Лобби закрыто.');
                    break;
                case '/lobbies/forget':
                    $returnTo = '/lobbies';
                    $lobbies->forgetClosed($id, positiveId($_POST, 'lobby'));
                    flash('Сессия удалена из вашей истории.');
                    break;
                case '/lobbies/kick':
                    $returnTo = '/lobbies';
                    $lobbyId = positiveId($_POST, 'lobby');
                    $returnTo = '/lobby?id=' . $lobbyId;
                    $lobbies->kick($id, $lobbyId, positiveId($_POST, 'member'));
                    flash('Участник исключён из лобби.');
                    break;
                case '/lobbies/leave':
                    $returnTo = '/lobbies';
                    $lobbies->leave($id, positiveId($_POST, 'lobby'));
                    flash('Вы вышли из лобби.');
                    break;
                case '/invitations/send':
                    $returnTo = '/lobbies';
                    $lobbyId = positiveId($_POST, 'lobby');
                    $returnTo = '/lobby?id=' . $lobbyId;
                    $invites->send($id, $lobbyId, positiveId($_POST, 'person'));
                    flash('Приглашение отправлено.');
                    break;
                case '/invitations/delete':
                    $returnTo = '/invitations';
                    $invites->deleteFromHistory($id, positiveId($_POST, 'invitation'));
                    flash('Приглашение удалено из истории.');
                    break;
                case '/invitations/accept':
                case '/invitations/decline':
                    $returnTo = '/invitations';
                    $accept = $path === '/invitations/accept';
                    $lobbyId = $invites->respond($id, positiveId($_POST, 'invitation'), $accept);
                    if ($accept) {
                        $returnTo = '/lobby?id=' . $lobbyId;
                    }
                    flash($accept ? 'Вы присоединились к лобби.' : 'Приглашение отклонено.');
                    break;
                default:
                    $renderPage('not-found', ['title' => 'Страница не найдена'], 404);
                    return;
            }
        } catch (RuleViolation $error) {
            flash($error->getMessage(), 'error');
        }
        redirect($returnTo);
    }

    $renderPage('not-found', ['title' => 'Страница не найдена'], 404);
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Не удалось обработать запрос. Проверьте журнал в окне сервера.';
}
