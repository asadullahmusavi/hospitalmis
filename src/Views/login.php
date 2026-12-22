<?php require __DIR__.'/partials/head.php' ?>
<body class="login">
<main>
  <?=brand()?>
  <form method="post" class="stack">
    <?php action('login') ?>
    <div><h1>Clinic sign in</h1><p>Sign in to your clinic workspace.</p></div>
    <?php if ($error): ?><div class="error" role="alert"><?=h($error)?></div><?php endif ?>
    <label>Username<input name="username" required autocomplete="username" autofocus></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button>Sign in <?=icon('arrow')?></button>
  </form>
  <small><?=icon('pin')?> Kabul, Afghanistan</small>
</main>
<div class="showcase" aria-hidden="true"><canvas></canvas></div>
</body></html>
