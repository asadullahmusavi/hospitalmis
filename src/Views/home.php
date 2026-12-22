<?php
$metrics=[];
if ($access->can('directory')) $metrics[]=['patients','Total patients',count($patients)];
if (isset($visits)) {
    $counts=array_count_values(array_column($visits,'status'));
    $flow=array_count_values(array_map([VisitQueue::class,'stage'],$visits));
    $total=count($visits)-($counts['Cancelled']??0);
    $metrics[]=['schedule','Visits today',$total];
}
if (isset($stats)) {
    $metrics[]=['wallet','Treatment receipts today',money($stats['collected'])];
    $metrics[]=['billing','Outstanding',money($stats['billed']-$stats['paid'])];
} elseif (isset($visits)) {
    $metrics[]=['clock','Waiting',$flow['Waiting']??0];
    $metrics[]=['check','Completed',$flow['Completed']??0];
}
if ($metrics) require __DIR__.'/partials/metrics.php';
?>
<?php if (isset($visits)): ?>
<div class="home-grid">
  <div>
    <div class="queue-bar panel">
      <a href="?p=schedule&stage=Waiting"><i></i>Waiting <b><?=$flow['Waiting']??0?></b></a>
      <a href="?p=schedule&stage=In%20chair"><i></i>In chair <b><?=$flow['In chair']??0?></b></a>
      <?php if ($access->can('care')): ?><a href="?p=followups"><?=icon('followups')?> Follow-ups due <b><?=$dueCount?></b><?=icon('arrow')?></a><?php endif ?>
    </div>
    <?php require __DIR__.'/partials/visits.php' ?>
  </div>
  <div class="home-rail">
    <section class="panel today-plot">
      <h2>Visit progress</h2>
      <?php $done=$flow['Completed']??0; $percent=round($done*100/max(1,$total)); ?>
      <div class="progress-ring" style="--progress:<?=$percent?>%"><div><strong><?=$percent?>%</strong><small>Completed</small></div></div>
      <?php foreach (['Booked','Waiting','In chair','Completed','Cancelled'] as $stage): ?>
        <a class="row" href="?p=schedule&amp;stage=<?=urlencode($stage)?>"><span class="badge <?=str_replace(' ','',$stage)?>"><?=$stage?></span><b><?=$flow[$stage]??0?></b></a>
      <?php endforeach ?>
    </section>
    <section class="panel today-plot">
      <div class="row"><h2>Appointments</h2><small>Last 7 days</small></div>
      <div class="bars">
        <?php foreach ($week as $weekday=>$n): ?>
          <div><b><?=$n?></b><i style="height:<?=max(2,82*$n/max(1,...array_values($week)))?>px"></i><?=$weekday?></div>
        <?php endforeach ?>
      </div>
    </section>
  </div>
</div>
<?php else: ?>
<section class="panel launch">
  <h2>Welcome, <?=h($me['full_name'])?></h2>
  <?php foreach (['billing','expenses','reports','patients','followups','attendance'] as $destination): if (!isset($pages[$destination])) continue; ?>
    <a class="line" href="?p=<?=$destination?>"><span><?=icon($destination)?> <?=h($pages[$destination])?></span><?=icon('arrow')?></a>
  <?php endforeach ?>
</section>
<?php endif ?>
