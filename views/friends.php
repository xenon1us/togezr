<?php
use function Togezr\{actionButton, e, personLabel};
require_once __DIR__ . '/components.php';
?>
<div class="heading"><h1>Друзья</h1></div>
<div class="columns">
  <div class="flow" data-live="contacts">
    <section class="panel" aria-labelledby="friend-list">
      <div class="panel-head"><h2 id="friend-list">Список друзей</h2><span class="count"><?= count($friends) ?></span></div>
      <?php if ($friends === []): ?>
        <p class="empty">Тут появятся пользователи, с которыми вы подружились.</p>
      <?php endif; ?>
      <?php foreach ($friends as $person): ?>
        <div class="row">
          <?php personLabel($person) ?>
          <?php actionButton('/friends/remove', ['person' => $person['id']], 'Удалить', 'subtle') ?>
        </div>
      <?php endforeach; ?>
    </section>
    <section class="panel" aria-labelledby="incoming">
      <div class="panel-head"><h2 id="incoming">Входящие заявки</h2><span class="count"><?= count($incoming) ?></span></div>
      <?php if ($incoming === []): ?><p class="empty">Новых заявок нет.</p><?php endif; ?>
      <?php foreach ($incoming as $person): ?>
        <div class="row">
          <?php personLabel($person) ?>
          <div class="actions">
            <?php actionButton('/friends/decline', ['person' => $person['id']], 'Отклонить', 'subtle') ?>
            <?php actionButton('/friends/accept', ['person' => $person['id']], 'Принять', 'primary') ?>
          </div>
        </div>
      <?php endforeach; ?>
    </section>
    <?php if ($outgoing !== []): ?>
      <section class="panel" aria-labelledby="outgoing">
        <div class="panel-head"><h2 id="outgoing">Отправленные заявки</h2></div>
        <?php foreach ($outgoing as $person): ?>
          <div class="row"><?php personLabel($person) ?><span class="muted">Ожидает ответа</span></div>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
  </div>
  <section class="panel search-panel" aria-labelledby="find-friends">
    <div class="panel-head"><h2 id="find-friends">Найти пользователя</h2></div>
    <form method="get" action="/friends" class="stack search-form">
      <label for="q">Имя пользователя</label>
      <div class="search-fields">
        <input id="q" name="q" type="search" value="<?= e($search) ?>" placeholder="Например, gamer" maxlength="40" required>
        <button class="button secondary" type="submit">Найти</button>
      </div>
    </form>
    <div data-live="user-search-results">
    <?php if ($search !== '' && $matches === []): ?><p class="empty">По этому имени никого не нашли.</p><?php endif; ?>
    <?php foreach ($matches as $person): ?>
      <div class="row search-result">
        <?php personLabel($person) ?>
        <?php if ($person['status'] === null): ?>
          <?php actionButton('/friends/send', ['person' => $person['id']], 'Добавить') ?>
        <?php else: ?>
          <span class="muted"><?= $person['status'] === 'accepted' ? 'В друзьях' : 'Заявка существует' ?></span>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
  </section>
</div>
