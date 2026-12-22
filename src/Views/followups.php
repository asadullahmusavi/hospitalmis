<?php
$groups = ['overdue'=>'Overdue','today'=>'Due today','upcoming'=>'Upcoming'];
$counts = array_fill_keys(array_keys($groups), 0);
foreach ($items as $index=>$item) {
    $bucket = $item['due_on']<$today ? 'overdue' : ($item['due_on']===$today ? 'today' : 'upcoming');
    $items[$index]['bucket']=$bucket;
    $counts[$bucket]++;
}
$metrics = [
    ['clock','Overdue',$counts['overdue']],
    ['followups','Due today',$counts['today']],
    ['schedule','Upcoming',$counts['upcoming']],
    ['wallet','Unscheduled estimates',money(array_sum(array_column($items,'estimate')))]
];
require __DIR__.'/partials/metrics.php';
?>
<section class="panel records">
  <div class="panel-head">
    <h2>Awaiting booking <span class="counter"><?=count($items)?></span></h2>
    <input type="search" data-filter placeholder="Search follow-ups" aria-label="Search follow-ups">
  </div>
  <div class="filters">
    <?php foreach ([''=>'All']+$groups as $key=>$label): ?>
      <button data-stage="<?=$key?>" aria-pressed="<?=$key===''?'true':'false'?>"><?=$label?></button>
    <?php endforeach ?>
  </div>
  <div class="scroll">
    <table>
      <thead><tr><th>Follow-up</th><th>Patient</th><th>Service</th><th>Estimate</th><th>Due date</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr data-state="<?=$item['bucket']?>">
            <td><span class="badge <?=$item['bucket']?>"><?=$groups[$item['bucket']]?></span></td>
            <td>
              <a href="?p=patients&id=<?=$item['patient_id']?>"><?=h($item['patient'])?></a>
              <small><?=h($item['phone'])?></small>
            </td>
            <td><?=h($item['service'])?><small><?=$item['teeth']?'FDI '.h($item['teeth']):'General visit'?></small></td>
            <td><?=money($item['estimate'])?></td>
            <td><?=date('j M Y',strtotime($item['due_on']))?></td>
            <td><?php require __DIR__.'/partials/plan-book.php' ?></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <p class="no-results" <?=$items?'hidden':''?>>
    <?=$items?'No matching follow-ups.':'No pending bookings. Add a plan item from a patient profile to track a follow-up.'?>
  </p>
</section>
