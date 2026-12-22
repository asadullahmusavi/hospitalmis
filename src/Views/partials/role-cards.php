<?php
$members=array_count_values(array_column(array_filter($team,fn($r)=>$r['active']),'role_code'));
$moduleCount=count(array_merge(...array_values(Access::GROUPS)));
?>
<div class="role-cards">
  <?php foreach (Access::ROLES as $role=>$label):
    $enabled=$role==='admin'?$moduleCount:count($permissions[$role]);
    $count=$members[$role]??0;
  ?>
    <a class="panel role-card <?=$role?>" href="?p=staff&amp;stage=<?=$role?>" title="View <?=h($label)?> staff">
      <div class="row">
        <span class="role-icon"><?=icon($role)?></span>
        <span class="gauge" title="Enabled permissions out of <?=$moduleCount?> configurable permissions" data-gauge="<?=$role?>" style="--share:<?=100*$enabled/$moduleCount?>%">
          <span><?=$enabled?>/<?=$moduleCount?></span>
        </span>
      </div>
      <strong><?=$label?></strong>
      <div class="row"><small><?=$count?> active <?=$count===1?'employee':'employees'?></small><?=icon('arrow')?></div>
    </a>
  <?php endforeach ?>
</div>
