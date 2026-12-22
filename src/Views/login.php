<?php require __DIR__.'/partials/head.php' ?>
<body class="login">
<main>
  <?=brand()?>
  <?php if (!empty($flash)): ?><p class="ok"><?=h($flash)?></p><?php endif ?>
  <form method="post" class="stack">
    <?php action('login') ?>
    <div><h1>Clinic sign in</h1><p>Use your staff account to open the workspace.</p></div>
    <?php if ($error): ?><div class="error" role="alert"><?=h($error)?></div><?php endif ?>
    <label>Username<span class="sign-field"><?=icon('user')?><input name="username" required autocomplete="username" autofocus></span></label>
    <label>Password<span class="sign-field"><?=icon('lock')?><input type="password" name="password" required autocomplete="current-password"></span></label>
    <button>Sign in <?=icon('arrow')?></button>
  </form>
  <small><?=icon('pin')?> Kabul, Afghanistan</small>
</main>
<div class="showcase" aria-hidden="true">
  <div class="model-title"><?=icon('cube')?> Permanent dentition</div>
  <canvas></canvas>
  <div class="model-foot"><span>Dental chart</span><span>32 teeth · FDI</span></div>
</div>
<?php require __DIR__.'/partials/startup.php' ?>
</body></html>
