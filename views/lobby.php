<?php
use function Togezr\{actionButton, e, personLabel};
require_once __DIR__ . '/components.php';
$open = $lobby['closed_at'] === null;
$memberCount = count($lobby['members']);
$full = $memberCount >= (int) $lobby['capacity'];
?>
<div class="heading">
  <a class="back" href="/lobbies">Мои лобби</a>
  <h1><?= e($lobby['name']) ?></h1>
  <p class="intro" data-live="lobby-summary"><?= $open ? 'Приватное лобби' : 'Лобби закрыто' ?> · <?= $memberCount ?> из <?= e($lobby['capacity']) ?> мест</p>
</div>
<div class="columns">
  <section class="panel" aria-labelledby="members" data-live="lobby-members">
    <div class="panel-head"><h2 id="members">Участники</h2><span class="count"><?= $memberCount ?></span></div>
    <?php foreach ($lobby['members'] as $member): ?>
      <div class="row">
        <?php personLabel($member, true) ?>
        <div class="member-actions">
          <?php if ((int) $member['id'] === (int) $lobby['owner_id']): ?><span class="status">Владелец</span><?php endif; ?>
          <?php if ((int) $member['id'] === (int) $user['id']): ?>
            <span class="status">Вы</span>
          <?php elseif ($member['friend_status'] === 'accepted'): ?>
            <span class="status">Ваш друг</span>
          <?php elseif ($member['friend_status'] === 'pending'): ?>
            <?php if ((int) $member['requested_by'] === (int) $user['id']): ?>
              <span class="status">Заявка отправлена</span>
            <?php else: ?>
              <a class="status" href="/friends">Входящая заявка</a>
            <?php endif; ?>
          <?php else: ?>
            <?php actionButton('/friends/send', ['person' => $member['id'], 'from_lobby' => $lobby['id']], 'Добавить в друзья') ?>
          <?php endif; ?>
          <?php if ($open && $lobby['is_owner'] && (int) $member['id'] !== (int) $user['id']): ?>
            <?php actionButton('/lobbies/kick', ['lobby' => $lobby['id'], 'member' => $member['id']], 'Исключить', 'subtle', 'Исключить ' . $member['display_name']) ?>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </section>
  <div class="flow" data-live="lobby-management">
  <?php if ($open): ?>
      <?php if ($lobby['is_owner']): ?>
        <section class="panel" aria-labelledby="invite-people">
          <div class="panel-head"><h2 id="invite-people">Пригласить друзей</h2></div>
          <?php if ($full): ?><p class="empty">Все места заняты.</p><?php endif; ?>
          <?php if (!$full && $inviteOptions === []): ?>
            <p class="empty">Сейчас нет друзей, которых можно пригласить.</p>
          <?php endif; ?>
          <?php foreach ($inviteOptions as $person): ?>
              <div class="row">
                <?php personLabel($person) ?>
                <?php if ((int) $person['is_invited'] === 1): ?>
                  <span class="status">Приглашён</span>
                <?php elseif (!$full): ?>
                  <?php actionButton('/invitations/send', ['lobby' => $lobby['id'], 'person' => $person['id']], 'Пригласить') ?>
                <?php endif; ?>
              </div>
          <?php endforeach; ?>
        </section>
        <div class="management"><?php actionButton('/lobbies/close', ['lobby' => $lobby['id']], 'Закрыть лобби', 'subtle') ?></div>
      <?php else: ?>
        <div class="management"><?php actionButton('/lobbies/leave', ['lobby' => $lobby['id']], 'Покинуть лобби') ?></div>
      <?php endif; ?>
  <?php endif; ?>
  </div>
</div>
