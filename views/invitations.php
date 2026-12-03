<?php
use function Togezr\{actionButton, e};
require_once __DIR__ . '/components.php';

$labels = ['accepted' => 'Принято', 'declined' => 'Отклонено', 'revoked' => 'Отозвано', 'expired' => 'Истекло'];
$pending = array_filter($invitations, static fn(array $item): bool => $item['status'] === 'pending');
$history = array_filter($invitations, static fn(array $item): bool => $item['status'] !== 'pending');
?>
<div class="heading"><h1>Приглашения</h1></div>
<div class="flow list-width" data-live="invitation-lists">
  <section class="panel" aria-labelledby="invite-inbox">
    <div class="panel-head"><h2 id="invite-inbox">Входящие</h2><span class="count"><?= count($pending) ?></span></div>
    <?php if ($pending === []): ?><p class="empty">Новых приглашений нет.</p><?php endif; ?>
    <?php foreach ($pending as $invitation): ?>
      <div class="row">
        <div class="row-copy"><strong><?= e($invitation['name']) ?></strong><span class="muted">Отправитель: <?= e($invitation['owner_name']) ?></span></div>
        <div class="actions">
          <?php actionButton('/invitations/decline', ['invitation' => $invitation['id']], 'Отклонить', 'subtle') ?>
          <?php actionButton('/invitations/accept', ['invitation' => $invitation['id']], 'Принять', 'primary') ?>
        </div>
      </div>
    <?php endforeach; ?>
  </section>
  <?php if ($history !== []): ?>
    <section class="panel" aria-labelledby="invite-history">
      <div class="panel-head"><h2 id="invite-history">История</h2></div>
      <?php foreach ($history as $invitation): ?>
        <div class="row history-row">
          <div class="row-copy"><strong><?= e($invitation['name']) ?></strong><span class="muted">Отправитель: <?= e($invitation['owner_name']) ?></span></div>
          <span class="status"><?= e($labels[$invitation['status']]) ?></span>
          <?php actionButton('/invitations/delete', ['invitation' => $invitation['id']], '×', 'history-delete', 'Удалить приглашение в «' . $invitation['name'] . '»') ?>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</div>
