<?php
declare(strict_types=1);

namespace Togezr;

function actionButton(string $url, array $fields, string $label, string $style = 'secondary'): void
{
    ?>
    <form method="post" action="<?= e($url) ?>">
      <?php csrfInput() ?>
      <?php foreach ($fields as $name => $value): ?>
        <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
      <?php endforeach; ?>
      <button class="button <?= e($style) ?>" type="submit"><?= e($label) ?></button>
    </form>
    <?php
}

function personLabel(array $person): void
{
    ?>
    <div class="person">
      <span class="avatar" aria-hidden="true"><?= e(mb_substr($person['display_name'], 0, 1)) ?></span>
      <div class="row-copy"><strong><?= e($person['display_name']) ?></strong>
      <span class="muted">@<?= e($person['username']) ?></span></div>
    </div>
    <?php
}
