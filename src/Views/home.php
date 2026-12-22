<?php require __DIR__.'/partials/pulse.php' ?>
<?php if (isset($visits)): ?>
<div class="queue-bar panel">
  <a href="?p=schedule&stage=Waiting"><i></i>Waiting <b data-flow="Waiting"><?=$flow['Waiting']??0?></b></a>
  <a href="?p=schedule&stage=In%20chair"><i></i>In chair <b data-flow="In chair"><?=$flow['In chair']??0?></b></a>
  <?php if ($access->can('care')): ?><a href="?p=followups"><?=icon('followups')?> Follow-ups due <b data-flow="due"><?=$dueCount?></b><?=icon('arrow')?></a><?php endif ?>
</div>
<a class="update-list" href="?p=home" hidden>Appointments have changed. Refresh today's list <?=icon('arrow')?></a>
<?php require __DIR__.'/partials/visits.php' ?>
<?php else: ?>
<section class="panel launch">
  <h2>Welcome, <?=h($me['full_name'])?></h2>
  <?php foreach (['billing','expenses','reports','patients','followups','attendance'] as $destination): if (!isset($pages[$destination])) continue; ?>
    <a class="line" href="?p=<?=$destination?>"><span><?=icon($destination)?> <?=h($pages[$destination])?></span><?=icon('arrow')?></a>
  <?php endforeach ?>
</section>
<?php endif ?>
