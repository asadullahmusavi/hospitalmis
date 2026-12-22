<?php if ($person):
$tabs = ['overview'=>['tooth','Overview'], 'rx'=>['rx','Prescriptions'], 'xrays'=>['xrays','X-rays'], 'history'=>['history','Visit history']];
foreach (['rx','xrays'] as $section) {
    if (!$access->can($section)) unset($tabs[$section]);
}
if (!$access->can('schedule') && !$access->can('care')) unset($tabs['history']);
?>
<div class="casebar">
  <div class="case-nav" aria-label="Patient sections">
    <?php foreach ($tabs as $key=>[$symbol,$label]): ?>
      <a href="?p=patients&amp;id=<?=$pid?>&amp;tab=<?=$key?>" <?=$tab===$key?'aria-current="page"':''?>>
        <?=icon($symbol)?><?=$label?>
        <?php if (isset($tabCounts[$key])): ?>
          <span><?=$tabCounts[$key]?></span>
        <?php endif ?>
      </a>
    <?php endforeach ?>
  </div>
  <small>Patient #<?=$pid?></small>
</div>
<?php if ($tab!=='overview'): ?>
  <div class="case-info"><?=avatar($person['name'],$pid)?>
    <b><?=h($person['name'])?></b> <span><?=h($person['dob'])?></span>
    <span><?=h($person['phone'])?></span>
    <?php if ($access->can('care')): ?><span class="allergy">Allergies · <?=h($person['allergies']?:'Unknown')?></span><?php endif ?>
  </div>
  <?php if ($tab==='history' && $access->can('care')): ?>
    <?php require __DIR__.'/partials/timeline.php' ?>
  <?php elseif ($tab==='rx'): ?>
    <?php require __DIR__.'/prescriptions.php' ?>
  <?php elseif ($tab==='xrays'): ?>
    <?php require __DIR__.'/xrays.php' ?>
  <?php endif ?>
<?php else: ?>
<section class="panel profile">
  <div class="profile-info">
    <a href="?p=patients"><?=icon('back')?> All patients</a>
    <div class="identity">
      <?=avatar($person['name'],$pid)?>
      <div><b>Patient #<?=$pid?></b><small>Born <?=h($person['dob'])?></small></div>
    </div>
    <div class="contact"><?=icon('phone')?> <?=h($person['phone'])?> <?=icon('pin')?> <?=h($person['city'])?></div>
    <?php if ($access->can('care')): ?>
    <small>Reason for visit</small><p><?=nl2br(h($person['concern'] ?: 'Not recorded'))?></p>
    <small>Allergies</small><p><?=h($person['allergies'] ?: 'Unknown')?></p>
    <?php endif ?>
  </div>
  <?php if ($access->can('care')): ?>
  <a class="profile-chart" <?=$access->can('intake')?'href="?p=admission&amp;id='.$pid.'"':''?>>
    <?php
      $permanent = array_filter($person['teeth'], static fn($code) => $code < 50);
      $primary = array_diff($person['teeth'], $permanent);
    ?>
    <div class="previews" data-findings="<?=h(json_encode($person['findings']))?>">
      <?php if ($permanent || !$primary): ?>
        <canvas aria-label="Permanent teeth" data-preview="<?=h(implode(',', $permanent))?>"></canvas>
      <?php endif ?>
      <?php if ($primary): ?>
        <canvas aria-label="Primary teeth" data-preview="<?=h(implode(',', $primary))?>"></canvas>
      <?php endif ?>
    </div>
    <div>
      <h2>Admission chart</h2>
      <small>Recorded findings</small>
      <div class="chips">
        <?php foreach ($person['teeth'] as $tooth): ?><span data-finding="<?=h($person['findings'][$tooth]??'Review')?>"><?=h($tooth)?> · <?=h($person['findings'][$tooth]??'Review')?></span><?php endforeach ?>
        <?php if (!$person['teeth']): ?><small>None selected</small><?php endif ?>
      </div>
      <?php if ($access->can('intake')): ?>Edit chart <?=icon('arrow')?><?php endif ?>
    </div>
  </a>
  <?php endif ?>
</section>
<?php if ($access->can('care')) require __DIR__.'/partials/plan.php' ?>
<?php endif ?>
<?php else: ?>
<section class="panel records">
  <div class="panel-head">
    <h2>Patient directory <span class="counter"><?=count($patients)?></span></h2>
    <input data-filter type="search" placeholder="Search name, phone or city" aria-label="Search patients">
  </div>
  <div class="scroll">
    <table>
      <thead><tr><th>Patient</th><th>Patient ID</th><th>Mobile number</th><th>Birth date</th><th>City / district</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($patients as $id=>$p): ?>
          <tr>
            <td><a class="identity" href="?p=patients&id=<?=$id?>"><?=avatar($p['name'],$id)?><?=h($p['name'])?></a></td>
            <td>#<?=$id?></td><td><?=h($p['phone'])?></td><td><?=h($p['dob'])?></td><td><?=h($p['city'])?></td>
            <td><a href="?p=patients&id=<?=$id?>">Open <?=icon('arrow')?></a></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <p class="no-results" <?=$patients?'hidden':''?>><?=$patients?'No matching patients.':'Add your first patient to start booking.'?></p>
</section>
<?php endif ?>
