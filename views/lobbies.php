<?php
use function Togezr\{actionButton, csrfInput, e};
require_once __DIR__ . '/components.php';
$openLobbies = array_filter($lobbies, static fn(array $item): bool => $item['closed_at'] === null);
$closedLobbies = array_filter($lobbies, static fn(array $item): bool => $item['closed_at'] !== null);
?>
<div class="heading"><h1>Мои лобби</h1></div>
<div class="columns">
  <div class="flow" data-live="lobby-lists">
    <section class="panel" aria-labelledby="lobby-list">
      <div class="panel-head"><h2 id="lobby-list">Ваши сессии</h2><span class="count"><?= count($openLobbies) ?></span></div>
      <?php if ($openLobbies === []): ?><p class="empty">Создайте лобби или примите приглашение друга.</p><?php endif; ?>
      <?php foreach ($openLobbies as $item): ?>
        <a class="row row-link" href="/lobby?id=<?= e($item['id']) ?>">
          <div class="row-copy"><strong><?= e($item['name']) ?></strong><span class="muted">Владелец: <?= e($item['owner_name']) ?></span></div>
          <span class="status"><?= e($item['member_count']) ?> из <?= e($item['capacity']) ?></span>
        </a>
      <?php endforeach; ?>
    </section>
    <section class="panel" aria-labelledby="lobby-history">
      <div class="panel-head"><h2 id="lobby-history">История сессий</h2><span class="count"><?= count($closedLobbies) ?></span></div>
      <?php if ($closedLobbies === []): ?><p class="empty">Закрытых сессий пока нет.</p><?php endif; ?>
      <?php foreach ($closedLobbies as $item): ?>
        <div class="row history-row">
          <a class="row-copy history-link" href="/lobby?id=<?= e($item['id']) ?>"><strong><?= e($item['name']) ?></strong><span class="muted">Закрыто</span></a>
          <span class="status"><?= e($item['member_count']) ?> из <?= e($item['capacity']) ?></span>
          <?php actionButton('/lobbies/forget', ['lobby' => $item['id']], '×', 'history-delete', 'Удалить из истории сессию «' . $item['name'] . '»') ?>
        </div>
      <?php endforeach; ?>
    </section>
  </div>
  <section class="panel" aria-labelledby="create-lobby">
    <div class="panel-head"><h2 id="create-lobby">Создать лобби</h2></div>
    <form method="post" action="/lobbies/create" class="stack padded">
      <?php csrfInput() ?>
      <label for="name">Название</label>
      <input id="name" name="name" placeholder="Например, вечерняя сессия" maxlength="60" required>
      <label for="capacity">Мест вместе с вами</label>
      <select id="capacity" name="capacity">
        <?php for ($size = 2; $size <= 8; $size++): ?><option<?= $size === 4 ? ' selected' : '' ?>><?= $size ?></option><?php endfor; ?>
      </select>
      <button class="button primary" type="submit">Создать</button>
    </form>
  </section>
</div>
