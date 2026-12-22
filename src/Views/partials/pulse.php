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
$waits=[];
foreach ($visits??[] as $visit) {
    if (VisitQueue::stage($visit)==='Waiting') $waits[]=max(0,intdiv(time()-strtotime($visit['arrived_at']),60));
}
$range=($_GET['days']??'')==='14'?14:7;
$signature=isset($visits)?hash('sha256',serialize(array_map(fn($v)=>[$v['id'],$v['starts_at'],$v['dentist_id'],$v['service'],VisitQueue::stage($v)],$visits))):'';
?>
<div id="pulse" data-list="<?=$signature?>" data-due="<?=$dueCount?>">
<?php if ($metrics) require __DIR__.'/metrics.php' ?>
<?php if (isset($activity)):
    $series=array_slice($activity,-$range,null,true);
    $peak=max(1,max(array_column($series,0)));
    $sum=array_sum(array_column($series,0));
    $prior=array_sum(array_column(array_slice($activity,0,7),0));
?>
<div class="insights">
  <section class="panel activity">
    <div class="row">
      <h2><?=isset($visits)?'Appointment activity':'Treatment receipts'?></h2>
      <div class="switch-days"><?php foreach ([7,14] as $length): ?>
        <a href="?p=home&amp;days=<?=$length?>" <?=$range===$length?'aria-current="true"':''?>><?=$length?> days</a>
      <?php endforeach ?></div>
    </div>
    <div class="graph-key"><b><?=isset($visits)?$sum.' visits':money($sum)?></b>
      <?php if ($range===7): ?><small><?=sprintf('%+d',$sum-$prior)?><?=isset($visits)?'':' AFN'?> vs prior week</small><?php endif ?>
      <?php if (isset($visits)): ?><span>All visits</span><span>Completed</span><?php endif ?>
    </div>
    <div class="histogram">
    <?php foreach ($series as $date=>[$volume,$complete]):
      $hint=date('D, j M',strtotime($date)).' · '.(isset($visits)?"$volume visits · $complete completed":money($volume)); ?>
      <a href="<?=isset($visits)?'?p=schedule&amp;day='.$date:'?p=billing'?>" title="<?=h($hint)?>" aria-label="<?=h($hint)?>">
        <div><i style="--height:<?=100*$volume/$peak?>%"><b><?=number_format($volume)?></b></i>
        <?php if (isset($visits)): ?><i style="--height:<?=100*$complete/$peak?>%"></i><?php endif ?></div>
        <small><?=date($range===7?'D':'j',strtotime($date))?></small>
      </a>
    <?php endforeach ?>
    </div>
    <div class="sync-line"><span data-sync>Updated <?=date('H:i:s')?></span><small>Refreshes every 30 seconds</small></div>
  </section>
  <?php if (isset($visits)):
    $stages=['Booked'=>'#5572ef','Waiting'=>'#e89020','In chair'=>'#9670db','Completed'=>'#139983'];
    $cursor=0; $arcs=[];
    foreach ($stages as $stage=>$color) {
        $next=$cursor+100*($flow[$stage]??0)/max(1,$total);
        $arcs[]="$color $cursor% $next%";
        $cursor=$next;
    } ?>
  <section class="panel distribution">
    <div class="row"><h2>Today's queue</h2><a href="?p=schedule">Open schedule <?=icon('arrow')?></a></div>
    <div class="mix">
      <div class="donut" style="--mix:<?=$total?implode(',',$arcs):'#dce2ef 0% 100%'?>">
        <div><strong><?=$total?></strong><small>Visits</small></div>
      </div>
      <div class="stage-list">
        <?php foreach ($stages as $stage=>$color): ?>
        <a href="?p=schedule&amp;stage=<?=urlencode($stage)?>" style="--dot:<?=$color?>"><span><?=$stage?></span><b data-stage-count="<?=$stage?>"><?=$flow[$stage]??0?></b></a>
        <?php endforeach ?>
      </div>
    </div>
    <div class="sync-line"><?php if ($waits): ?><b>Longest wait · <?=max($waits)?> min</b><?php else: ?><b><?=round(100*($flow['Completed']??0)/max($total,1))?>% completed</b><?php endif ?><a href="?p=schedule&amp;stage=Cancelled"><?=$flow['Cancelled']??0?> cancelled</a></div>
  </section>
  <?php endif ?>
</div>
<?php endif ?>
</div>
