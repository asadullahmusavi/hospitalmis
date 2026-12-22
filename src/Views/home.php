<?php
$counts = array_count_values(array_column($visits, 'status'));
$metrics = [
    ['patients','Total patients',count($patients)],
    ['schedule','Visits today',count($visits)-($counts['Cancelled']??0)],
    ['wallet','Collected today',money($stats['collected'])],
    ['billing','Outstanding',money($stats['billed']-$stats['paid'])]
];
require __DIR__.'/partials/metrics.php';
$flow = array_count_values(array_map([VisitQueue::class,'stage'],$visits));
$total = count($visits);
$booked = ($counts['Booked']??0)*100/max(1,$total);
$done = $booked + ($counts['Completed']??0)*100/max(1,$total);
?>
<div class="insights">
  <section class="panel plot">
    <div class="row"><h2>Appointment volume</h2><small>Last 7 days</small></div>
    <div class="bars">
      <?php foreach ($week as $weekday => $n): ?>
        <div><b><?=$n?></b><i style="height:<?=max(2,102*$n/max(1,...array_values($week)))?>px"></i><?=$weekday?></div>
      <?php endforeach ?>
    </div>
  </section>
  <section class="panel plot">
    <div class="row"><h2>Today's schedule</h2><a href="?p=schedule">View all <?=icon('arrow')?></a></div>
    <div class="distribution">
      <div class="donut" style="--booked:<?=$booked?>%;--done:<?=$done?>%;--last:<?=$total?'#fb8c80':'#e7edf5'?>">
        <strong><?=$total?></strong><small>Total</small>
      </div>
      <div class="legend">
        <?php foreach (['Booked','Completed','Cancelled'] as $status): ?>
          <div class="row"><span class="<?=$status?>"><?=$status==='Booked'?'Open':$status?></span><b><?=$counts[$status]??0?></b></div>
        <?php endforeach ?>
      </div>
    </div>
  </section>
</div>

<div class="queue-bar panel">
  <a href="?p=schedule&stage=Waiting"><i></i>Waiting <b><?=$flow['Waiting']??0?></b></a>
  <a href="?p=schedule&stage=In%20chair"><i></i>In chair <b><?=$flow['In chair']??0?></b></a>
  <a href="?p=followups"><?=icon('followups')?> Follow-ups due <b><?=$dueCount?></b><?=icon('arrow')?></a>
</div>
