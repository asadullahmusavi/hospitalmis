<?php require __DIR__.'/partials/head.php' ?>
<body class="app" data-page="<?=$page?>">
<aside>
  <?=brand()?>
  <nav aria-label="Main navigation">
    <small>Workspace</small>
    <?php foreach ($pages as $key => $label): ?>
      <?php if ($key === 'clinic'): ?><small>Management</small><?php endif ?>
      <a href="?p=<?=$key?>" title="<?=$label?>" <?=$key === $page ? 'aria-current="page"' : ''?>>
        <?=icon($key)?><span><?=$label?></span>
        <?php if ($key==='followups' && $dueCount): ?><span class="due-count"><?=$dueCount?></span><?php endif ?>
      </a>
    <?php endforeach ?>
  </nav>
  <footer>
    <div class="clinic-location"><?=icon('pin')?><span>Kabul, Afghanistan</span></div>
    <div class="account">
      <?=avatar('Clinic Admin',0)?>
      <div><b>Clinic Admin</b><small>Administrator</small></div>
      <form method="post"><?php action('logout')?><button title="Sign out" aria-label="Sign out" class="bare"><?=icon('logout')?></button></form>
    </div>
  </footer>
</aside>
<div class="workspace">
  <div class="topbar">
    <button class="bare" id="toggle-sidebar" aria-label="Toggle sidebar"><?=icon('panel')?></button>
    <div class="crumb">Workspace <?=icon('arrow')?> <b><?=$pages[$page]?></b></div>
    <div class="lookup">
      <?=icon('search')?><input type="search" autocomplete="off" id="lookup" placeholder="Find a patient" aria-label="Find a patient"><kbd>Ctrl K</kbd>
      <div class="results" hidden>
        <?php foreach ($patients as $key=>$item): ?>
          <a href="?p=patients&id=<?=$key?>"><?=h($item['name'])?> <small>#<?=$key?> · <?=h($item['phone'])?></small></a>
        <?php endforeach ?>
        <small hidden>No matching patients</small>
      </div>
    </div>
    <span class="date"><?=icon('schedule')?> <?=date('D, j M Y')?></span>
    <time><?=date('H:i')?></time>
  </div>
  <main>
    <header>
      <h1><?=h($title)?></h1>
      <div class="actions">
        <?php if ($page === 'admission'): ?>
          <a class="button secondary" href="?p=patients<?=$pid?'&id='.$pid:''?>">Cancel</a>
          <button form="admission"><?=icon('check')?> <?=$pid ? 'Save changes' : 'Save patient'?></button>
        <?php elseif ($page !== 'clinic'): ?>
          <a class="button secondary" href="?p=admission<?=$pid?'&id='.$pid:''?>"><?=icon($pid?'edit':'admission')?> <?=$pid?'Edit patient':'Add patient'?></a>
          <button data-open="book"><?=icon('plus')?> Book appointment</button>
        <?php endif ?>
      </div>
    </header>
    <?php if ($error):
      $retry = match ($task) {
          'book','dentist','service','plan' => $task,
          'reschedule' => 'move'.(int)($_POST['id']??0),
          'complete' => 'visit'.(int)($_POST['id']??0),
          'pay' => 'bill'.(int)($_POST['id']??0),
          default => ''
      };
      $submitted = array_intersect_key($_POST, array_flip([
          'day','time','patient','dentist','service','notes','tooth','fee','name','price','specialty','amount','method','due','estimate','item'
      ]));
    ?>
      <div class="error" role="alert" data-retry="<?=h($retry)?>" data-values="<?=h(json_encode($submitted))?>"><?=h($error)?></div>
    <?php endif ?>
    <?php if ($flash): ?><div class="ok" role="status"><?=icon('check')?> <?=h($flash)?></div><?php endif ?>
    <?php require __DIR__ . '/' . $page . '.php' ?>
    <?php if (isset($visits)) require __DIR__.'/partials/visits.php' ?>
    <?php if ($page !== 'admission' && $page !== 'clinic') require __DIR__.'/partials/booking.php' ?>
  </main>
</div>
</body></html>
