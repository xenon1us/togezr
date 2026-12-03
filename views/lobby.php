<?php
use function Togezr\{actionButton, e, personLabel};
require_once __DIR__ . '/components.php';
$open = $lobby['closed_at'] === null;
$memberCount = count($lobby['members']);
?>
<div class="heading">
  <a class="back" href="/lobbies">Мои лобби</a>
  <h1><?= e($lobby['name']) ?></h1>
  <p class="intro"><?= $open ? 'Приватное лобби' : 'Лобби закрыто' ?> · <?= $memberCount ?> из <?= e($lobby['capacity']) ?> мест</p>
</div>
<div class="columns">
  <section class="panel" aria-labelledby="members">
    <div class="panel-head"><h2 id="members">Участники</h2><span class="count"><?= $memberCount ?></span></div>
    <?php foreach ($lobby['members'] as $member): ?>
      <div class="row">
        <?php personLabel($member) ?>
        <?php if ((int) $member['id'] === (int) $lobby['owner_id']): ?><span class="status">Владелец</span><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </section>
  <?php if ($open): ?>
    <div class="flow">
      <?php if ($lobby['is_owner']): ?>
        <section class="panel" aria-labelledby="invite-people">
          <div class="panel-head"><h2 id="invite-people">Пригласить друзей</h2></div>
          <?php if ($memberCount >= (int) $lobby['capacity']): ?>
            <p class="empty">Все места заняты.</p>
          <?php elseif ($eligible === []): ?>
            <p class="empty">Сейчас нет друзей, которых можно пригласить.</p>
          <?php else: ?>
            <?php foreach ($eligible as $person): ?>
              <div class="row">
                <?php personLabel($person) ?>
                <?php actionButton('/invitations/send', ['lobby' => $lobby['id'], 'person' => $person['id']], 'Пригласить') ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </section>
        <div class="management"><?php actionButton('/lobbies/close', ['lobby' => $lobby['id']], 'Закрыть лобби', 'subtle') ?></div>
      <?php else: ?>
        <div class="management"><?php actionButton('/lobbies/leave', ['lobby' => $lobby['id']], 'Покинуть лобби') ?></div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
