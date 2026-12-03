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
</head>
<body class="<?= $user === null ? 'guest' : 'signed-in' ?>">
<a class="skip" href="#content">Перейти к содержимому</a>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= $user === null ? '/login' : '/friends' ?>">Togezr</a>
    <?php if ($user !== null): ?>
      <nav aria-label="Основная навигация">
        <?php foreach ($navigation as $url => $label): ?>
          <a href="<?= e($url) ?>"<?= $url === $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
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
</body>
</html>
