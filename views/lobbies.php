<?php
use function Togezr\{csrfInput, e};
?>
<div class="heading"><h1>Мои лобби</h1></div>
<div class="columns">
  <section class="panel" aria-labelledby="lobby-list">
    <div class="panel-head"><h2 id="lobby-list">Ваши сессии</h2><span class="count"><?= count($lobbies) ?></span></div>
    <?php if ($lobbies === []): ?><p class="empty">Создайте лобби или примите приглашение друга.</p><?php endif; ?>
    <?php foreach ($lobbies as $item): ?>
      <a class="row row-link" href="/lobby?id=<?= e($item['id']) ?>">
        <div class="row-copy"><strong><?= e($item['name']) ?></strong>
          <span class="muted"><?= $item['closed_at'] === null ? 'Владелец: ' . e($item['owner_name']) : 'Закрыто' ?></span>
        </div>
        <span class="status"><?= e($item['member_count']) ?> из <?= e($item['capacity']) ?></span>
      </a>
    <?php endforeach; ?>
  </section>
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
