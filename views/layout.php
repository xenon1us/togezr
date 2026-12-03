<?php
use function Togezr\{csrfInput, e};

$navigation = ['/friends' => 'Друзья', '/lobbies' => 'Мои лобби', '/invitations' => 'Приглашения'];
$active = match ($view) {
    'lobby' => '/lobbies',
    default => '/' . $view,
};
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <title><?= e($title) ?> · Togezr</title>
  <link rel="stylesheet" href="/assets/app.css">
  <?php if ($user !== null): ?><script src="/assets/live.js" defer></script><?php endif; ?>
</head>
<body class="<?= $user === null ? 'guest' : 'signed-in' ?>"<?php if ($user !== null): ?> data-user-id="<?= e($user['id']) ?>"<?php endif; ?>>
<a class="skip" href="#content">Перейти к содержимому</a>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= $user === null ? '/login' : '/friends' ?>">Togezr</a>
    <?php if ($user !== null): ?>
      <nav aria-label="Основная навигация">
        <?php foreach ($navigation as $url => $label): ?>
          <a href="<?= e($url) ?>"<?= $url === $active ? ' aria-current="page"' : '' ?>>
            <?= e($label) ?>
            <?php if ($url === '/invitations'): ?>
              <?php $pendingCount = count($liveInvitations ?? []); ?>
              <span class="invite-badge" id="invite-badge" aria-label="Новых приглашений: <?= $pendingCount ?>"<?= $pendingCount === 0 ? ' hidden' : '' ?>><?= $pendingCount ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
      <div class="account">
        <span title="@<?= e($user['username']) ?>"><?= e($user['display_name']) ?></span>
        <form action="/logout" method="post">
          <?php csrfInput() ?>
          <button type="submit" class="button subtle">Выйти</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</header>
<main id="content" class="shell">
  <?php if ($flash !== null): ?>
    <p class="notice <?= e($flash['kind']) ?>" role="<?= $flash['kind'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></p>
  <?php endif; ?>
  <?php require __DIR__ . '/' . $view . '.php' ?>
</main>
<?php if ($user !== null): ?><div class="toast-stack" id="invite-toasts" aria-live="polite"></div><?php endif; ?>
</body>
</html>
