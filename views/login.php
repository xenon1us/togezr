<?php use function Togezr\csrfInput; ?>
<div class="login-panel">
  <h1>Вход</h1>
  <p class="intro">Войдите, чтобы добавить друзей и собрать лобби.</p>
  <form class="stack" action="/login" method="post">
    <?php csrfInput() ?>
    <label for="username">Имя пользователя</label>
    <input id="username" name="username" autocomplete="username" required maxlength="40">
    <label for="password">Пароль</label>
    <input id="password" type="password" name="password" autocomplete="current-password" required maxlength="128">
    <button type="submit" class="button primary">Войти</button>
  </form>
  <details class="demo">
    <summary>Демонстрационные аккаунты</summary>
    <dl><dt>Player</dt><dd><code>player</code> / <code>player-demo</code></dd>
        <dt>Gamer</dt><dd><code>gamer</code> / <code>gamer-demo</code></dd></dl>
  </details>
</div>
