<?php
require __DIR__.'/partials/head.php';
$groups=[
    'Workspace'=>['home','patients','admission','schedule','followups','studio'],
    'Finance'=>['billing','expenses','reports'],
    'Supplies'=>['inventory','purchases','pos'],
    'Team'=>['attendance','payroll','staff','roles'],
    'Administration'=>['clinic','backups','settings']
];
?>
<body class="app" data-page="<?=$page?>">
<a class="skip" href="#content">Skip to workspace</a>
<div class="topbar">
  <div class="product">
    <button class="bare" id="toggle-sidebar" aria-controls="sidebar" aria-label="Toggle sidebar"><?=icon('panel')?></button>
    <a href="/" aria-label="Denta MIS overview"><?=brand()?></a>
  </div>
  <?php if ($access->can('directory')): ?>
    <div class="lookup">
      <?=icon('search')?><input type="search" autocomplete="off" id="lookup" placeholder="Find a patient by name, ID or phone" role="combobox" aria-autocomplete="list" aria-controls="matches" aria-expanded="false" aria-label="Find a patient"><kbd>Ctrl K</kbd>
      <div class="results" id="matches" role="listbox" aria-label="Matching patients" hidden>
        <?php foreach ($patients as $key=>$item): ?>
          <a role="option" tabindex="-1" aria-selected="false" id="match<?=$key?>" href="?p=patients&amp;id=<?=$key?>"><?=h($item['name'])?> <small>#<?=$key?> · <?=h($item['phone'])?></small></a>
        <?php endforeach ?>
        <small hidden>No matching patients</small>
      </div>
    </div>
  <?php endif ?>
  <button type="button" class="jump-open" data-open="jump" aria-keyshortcuts="Alt+j" aria-label="Quick navigation"><?=icon('panel')?> Jump to page <kbd>Alt J</kbd></button>
  <span class="date"><?=icon('schedule')?> <?=date('D, j M Y')?></span>
  <time><?=date('H:i')?></time>
  <button class="bare" id="full-screen" title="Toggle full screen" aria-label="Toggle full screen"><?=icon('fullscreen')?></button>
  <details class="account">
    <summary aria-label="My account"><?=avatar($me['full_name'],$me['user_id'])?>
      <span class="account-text"><?=h($me['full_name'])?><small><?=Access::ROLES[$me['role_code']]?></small></span>
      <?=icon('down')?>
    </summary>
    <div class="account-menu panel">
      <b><?=h($me['full_name'])?></b><small>@<?=h($me['username'])?> · <?=Access::ROLES[$me['role_code']]?></small>
      <a href="?p=attendance"><?=icon('attendance')?> My attendance</a>
      <button data-open="password" class="link"><?=icon('key')?> Change password</button>
      <form method="post"><?php action('logout')?><button class="link"><?=icon('logout')?> Sign out</button></form>
    </div>
  </details>
</div>
<aside id="sidebar">
  <div class="location"><span><?=icon('clinic')?></span><div><b>Dental clinic</b><small>Kabul, Afghanistan</small></div></div>
  <label class="nav-filter"><?=icon('search')?><input type="search" id="nav-filter" placeholder="Filter menu" aria-label="Filter navigation"></label>
  <nav aria-label="Main navigation">
    <?php foreach ($groups as $section=>$keys): $keys=array_intersect($keys,array_keys($pages)); if (!$keys) continue; ?>
      <div class="nav-group">
        <small><?=$section?></small>
        <?php foreach ($keys as $key): $label=$pages[$key]; ?>
          <a href="?p=<?=$key?>" title="<?=h($label)?>" aria-label="<?=h($label)?>" <?=$key===$page?'aria-current="page"':''?>>
            <?=icon($key)?><span><?=h($label)?></span>
            <?php if ($key==='followups' && $dueCount): ?><span class="due-count"><?=$dueCount?></span><?php endif ?>
          </a>
        <?php endforeach ?>
      </div>
    <?php endforeach ?>
    <p class="no-results" hidden>No matching pages</p>
  </nav>
  <footer>
    <?php $working=$shift && $shift['status']==='Present' && !$shift['clock_out']; ?>
    <a href="?p=attendance" title="Attendance"><?=icon('clock')?>
      <span><?=$working?'On shift since '.substr($shift['clock_in'],0,5):($shift?($shift['clock_out']?'Shift complete':$shift['status']):'Off shift')?></span>
    </a>
    <?php if (!$shift || $working): ?>
      <form method="post"><?php action($working?'punch-out':'punch-in') ?>
        <button class="secondary"><?=$working?'Clock out':'Clock in'?></button>
      </form>
    <?php endif ?>
  </footer>
</aside>
<div class="workspace">
  <main id="content">
    <header>
      <div class="page-title">
        <h1><?php if ($page==='patients' && $pid): ?><a class="back" title="Patient directory" href="?p=patients"><?=icon('back')?></a><?php endif ?><?=h($title)?></h1>
        <?php if ($page==='home'): ?><small><?=date('l, j F Y')?> · Kabul time</small>
        <?php elseif ($page==='roles'): ?><small>Choose what each role can open and change across the clinic.</small>
        <?php elseif ($page==='staff'): ?><small>Manage employee sign-ins, roles and account status.</small>
        <?php elseif ($page==='attendance'): ?><small><?=$access->can('supervise')?'Team attendance':'My attendance'?> · Kabul time</small>
        <?php elseif ($page==='backups'): ?><small>Encrypted snapshots of the clinic database, including X-rays and accounts.</small><?php endif ?>
      </div>
      <?php require __DIR__.'/partials/toolbar.php' ?>
    </header>
    <?php require __DIR__.'/partials/messages.php' ?>
    <?php require __DIR__ . '/' . $page . '.php' ?>
    <?php if (isset($visits) && $page!=='home') require __DIR__.'/partials/visits.php' ?>
    <?php if (($page==='expenses' || $page==='billing') && $access->can('expenses')) require __DIR__.'/partials/expense.php' ?>
    <?php if ($access->can('schedule') && in_array($page,['home','patients','schedule','followups'],true)) require __DIR__.'/partials/booking.php' ?>
  </main>
</div>
<dialog id="jump" aria-label="Quick navigation">
  <h2>Jump to page</h2>
  <input type="search" placeholder="Search available pages" aria-label="Find a page" autofocus>
  <div class="jump-list"></div>
  <small>↑ ↓ Navigate &nbsp; · &nbsp; Enter Open &nbsp; · &nbsp; Esc Close</small>
</dialog>
<?php if ($page==='studio' || ($page==='patients' && $pid && $access->can('care') && in_array($tab,['overview','history'],true))) {
    require __DIR__.'/partials/print-record.php';
} ?>
<dialog id="password">
  <h2><?=icon('key')?> Change password</h2>
  <form class="stack" method="post"><?php action('password') ?>
    <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
    <label>New password<input type="password" name="new_password" minlength="12" maxlength="72" autocomplete="new-password" required></label>
    <small>Use at least 12 characters. You will sign in again on all devices.</small>
    <button>Update password</button>
  </form>
</dialog>
<?php require __DIR__.'/partials/startup.php' ?>
</body></html>
