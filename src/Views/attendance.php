<?php
$counts=array_count_values(array_column(array_filter($roster,fn($r)=>$r['status']),'status'));
$metrics=[
    ['attendance','Present',$counts['Present']??0],
    ['schedule','On leave',$counts['Leave']??0],
    ['clock','Absent',$counts['Absent']??0],
    ['history','Hours · '.date('M Y',strtotime($day)),Attendance::hours((int)array_sum(array_column($month,'seconds')))]
];
?>
<section class="panel shift">
  <div class="identity"><?=avatar($me['full_name'],$me['user_id'])?>
    <div><b>My shift today</b><small><?=!$shift?'No clock-in recorded':($shift['status']==='Present'?substr($shift['clock_in'],0,5).' – '.($shift['clock_out']?substr($shift['clock_out'],0,5):'In progress'):$shift['status'])?></small></div>
  </div>
  <?php if (!$shift || $working): ?>
    <form method="post"><?php action($working?'punch-out':'punch-in')?><button><?=icon('clock')?> <?=$working?'Clock out':'Clock in'?></button></form>
  <?php endif ?>
  <form class="actions" method="get"><input type="hidden" name="p" value="attendance">
    <input type="date" name="day" aria-label="Attendance date" required max="<?=$today?>" value="<?=$day?>">
    <button class="secondary">View date</button>
    <a href="?p=attendance">Today</a>
  </form>
</section>
<?php require __DIR__.'/partials/metrics.php' ?>
<section class="panel records">
  <div class="panel-head">
    <h2><?=date('l, j M Y',strtotime($day))?></h2>
    <input data-filter type="search" placeholder="Search name or status" aria-label="Search attendance">
  </div>
  <div class="scroll">
    <table><thead><tr><th>Employee</th><th>Status</th><th>In</th><th>Out</th><th>Worked</th><th>Recorded by</th><?php if (!$scope): ?><th>Actions</th><?php endif ?></tr></thead>
    <tbody>
    <?php foreach ($roster as $r): ?>
      <tr>
        <td><div class="identity"><?=avatar($r['full_name'],$r['user_id'])?><div><?=h($r['full_name'])?><small><?=Access::ROLES[$r['role_code']]?></small></div></div></td>
        <td><span class="badge <?=match($r['status']){'Present'=>'Completed','Absent'=>'Cancelled','Leave'=>'Booked',default=>'unmarked'}?>"><?=$r['status']??'Unmarked'?></span></td>
        <td><?=h($r['clock_in']??'—')?></td><td><?=h($r['clock_out']??'—')?></td>
        <td><?=$r['seconds']!==null?Attendance::hours((int)$r['seconds']):'—'?></td>
        <td class="wrap-cell"><?=h($r['recorder']??'—')?><small><?=h($r['note'])?></small></td>
        <?php if (!$scope): ?><td><button class="link" data-open="adjust<?=$r['user_id']?>"><?=$r['status']?'Correct':'Record'?></button></td><?php endif ?>
      </tr>
    <?php endforeach ?>
    </tbody></table>
  </div>
  <p class="no-results" hidden>No matching shifts.</p>
</section>
<section class="panel records history-panel">
  <div class="panel-head"><h2><?=icon('history')?> <?=date('F Y',strtotime($day))?> · Attendance log</h2>
    <input type="search" data-filter placeholder="Search this month" aria-label="Search monthly attendance"></div>
  <div class="scroll"><table><thead><tr><th>Date</th><th>Employee</th><th>Status</th><th>In</th><th>Out</th><th>Worked</th><th>Note</th></tr></thead><tbody>
  <?php foreach ($month as $r): ?><tr><td><?=$r['work_day']?></td><td><?=h($r['full_name'])?></td><td><?=$r['status']?></td>
    <td><?=$r['clock_in']??'—'?></td><td><?=$r['clock_out']??'—'?></td>
    <td><?=$r['seconds']===null?'—':Attendance::hours((int)$r['seconds'])?></td><td class="wrap-cell"><?=h($r['note'])?></td></tr>
  <?php endforeach ?>
  </tbody></table></div>
  <p class="no-results" hidden>No matching attendance entries.</p>
</section>
<?php if (!$scope): foreach ($roster as $r): ?>
<dialog id="adjust<?=$r['user_id']?>">
  <h2>Attendance · <?=h($r['full_name'])?></h2>
  <p><?=date('l, j F Y',strtotime($day))?> · Kabul time</p>
  <form method="post" class="stack" data-adjust>
    <?php action('adjust') ?>
    <input type="hidden" name="employee" value="<?=$r['user_id']?>"><input type="hidden" name="work_day" value="<?=$day?>">
    <label>Status<select name="status"><?php foreach (['Present','Absent','Leave'] as $st): ?><option <?=$st===$r['status']?'selected':''?>><?=$st?></option><?php endforeach ?></select></label>
    <div class="pair">
      <label>Clock in<input type="time" name="start_time" value="<?=substr($r['clock_in']??'',0,5)?>"></label>
      <label>Clock out<input type="time" name="end_time" value="<?=substr($r['clock_out']??'',0,5)?>"></label>
    </div>
    <label>Reason<textarea name="reason" maxlength="180" rows="2" required></textarea></label>
    <button>Save attendance</button>
  </form>
</dialog>
<?php endforeach; endif ?>
