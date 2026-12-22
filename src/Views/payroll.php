<?php
$ym=substr($month,0,7);
$monthCaption=date('F Y',strtotime($month));
$paid=array_filter($register,fn($r)=>$r['expense_id']);
$metrics=[
 ['staff','Employees',count($register)],
 ['clock','Completed hours',Attendance::hours(array_sum(array_column($register,'worked')))],
 ['dentist','Commissions',money(array_sum(array_column($register,'commission')))],
 ['wallet','Paid',money(array_sum(array_column($paid,'net')))]
];
?>
<form class="panel period">
  <input type="hidden" name="p" value="payroll">
  <div class="actions">
    <a class="button secondary" title="Previous month" href="?p=payroll&month=<?=date('Y-m',strtotime($month.' -1 month'))?>"><?=icon('back')?></a>
    <h2><?=$monthCaption?></h2>
    <?php if ($ym<date('Y-m')): ?><a class="button secondary" title="Next month" href="?p=payroll&month=<?=date('Y-m',strtotime($month.' +1 month'))?>"><?=icon('arrow')?></a><?php endif ?>
  </div>
  <div class="actions"><a href="?p=payroll">This month</a>
    <input aria-label="Pay month" name="month" type="month" value="<?=$ym?>" max="<?=date('Y-m')?>" required><button>View month</button>
  </div>
</form>
<?php require __DIR__.'/partials/metrics.php' ?>
<section class="panel records">
  <div class="panel-head"><h2><?=icon('payroll')?> Payroll · <?=$monthCaption?></h2>
    <input type="search" data-filter placeholder="Search employees" aria-label="Search employees"></div>
  <div class="filters">
    <?php foreach (['','Setup','Open shifts','Review','Pending','Paid'] as $state): ?><button data-stage="<?=$state?>"><?=$state==='Review'?'Needs review':($state?:'All')?></button><?php endforeach ?>
  </div>
  <div class="scroll"><table>
    <thead><tr><th>Employee</th><th>Worked</th><th>Earned base</th><th>Commission</th><th>Net pay</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($register as $id=>$r): ?>
      <tr data-state="<?=$r['state']?>">
        <td><div class="identity"><?=avatar($r['full_name'],$id)?><div><?=h($r['payee']??$r['full_name'])?><small><?=Access::ROLES[$r['role_code']]?></small></div></div></td>
        <td><?=Attendance::hours($r['worked'])?><small><?=$r['hours_target']?'Target '.$r['hours_target'].'h':''?></small></td>
        <td><?=money($r['earned'])?>
          <?php if ($r['withheld']): ?><small class="warning-text">−<?=money($r['withheld'])?> shortfall</small><?php endif ?>
          <?php if ($r['overtime']): ?><small class="positive-text">+<?=money($r['overtime'])?> overtime</small><?php endif ?>
          <?php if ($r['credited']): ?><small><?=Attendance::hours($r['credited'])?> paid leave</small><?php endif ?>
        </td>
        <td><?=money($r['commission'])?><small><?=$r['rate']?($r['rate']/100).'% of '.money($r['collections']):''?></small></td>
        <td class="amount"><?=$r['pay_month']?money($r['net']):'—'?></td>
        <td><span class="badge <?=$r['expense_id']?'Completed':'pending'?>"><?=$r['state']?></span></td>
        <td><div class="actions">
          <?php if (!$r['expense_id']): ?><button class="link" data-open="terms<?=$id?>">Set pay</button><?php endif ?>
          <?php if ($r['pay_month']): ?><button class="link" data-open="payroll-pay<?=$id?>"><?=$r['expense_id']?'Payslip':'Review'?></button><?php endif ?>
        </div></td>
      </tr>
    <?php endforeach ?>
    </tbody></table></div>
  <p class="no-results" hidden>No matching employees.</p>
  <div class="matrix-note"><?=icon('clock')?> Paid leave fills missing hours up to the allowance. Only worked hours above target earn overtime. Shortfalls reduce base pay automatically. Only closed months can be paid.</div>
</section>
<?php foreach ($register as $id=>$r): ?>
<?php if (!$r['expense_id']): ?>
<dialog id="terms<?=$id?>">
  <h2>Set pay · <?=$monthCaption?></h2><p><?=h($r['full_name'])?> · AFN</p>
  <form method="post" class="stack">
    <?php action('terms',$id) ?><input type="hidden" name="month" value="<?=$ym?>">
    <div class="pair">
      <label>Monthly salary<input type="number" name="salary" required min="0" max="99999999" value="<?=$r['salary']??0?>"></label>
      <label>Scheduled hours<input type="number" name="hours_target" required min="1" max="744" value="<?=$r['hours_target']??176?>"></label>
    </div>
    <fieldset class="policy"><legend>Attendance rules</legend>
      <div class="triple">
        <label>Overtime (%)<input type="number" min="0" max="300" name="overtime_percent" required value="<?=$r['overtime_percent']??($r['pay_month']?0:150)?>"></label>
        <label>Paid days max<input type="number" min="0" max="31" name="leave_limit" required value="<?=$r['leave_limit']??0?>"></label>
        <label>Hours per day<input type="number" min="0" max="24" name="leave_hours" required value="<?=$r['leave_hours']??8?>"></label>
      </div>
      <small>150% pays 1.5 times the hourly rate. Set a paid leave limit to credit days marked Leave.</small>
    </fieldset>
    <?php if ($r['linked']): ?>
      <label>Dentist commission (%)<input type="number" name="rate" min="0" max="100" step="0.01" required value="<?=$r['rate']/100?>"></label>
      <small>Received in <?=$monthCaption?> · <?=money($r['collections'])?></small>
    <?php else: ?><input type="hidden" name="rate" value="0"><?php endif ?>
    <div class="pair">
      <?php foreach (['bonus','deduction'] as $field): ?><label><?=$field==='deduction'?'Additional deduction':'Bonus'?><input type="number" min="0" max="99999999" name="<?=$field?>" required value="<?=$r[$field]??0?>"></label><?php endforeach ?>
    </div>
    <button>Save monthly terms</button>
  </form>
</dialog>
<?php endif ?>
<?php if ($r['pay_month']): ?>
<dialog class="paper" id="payroll-pay<?=$id?>">
  <?=brand()?><h2><?=$r['expense_id']?'Paid payslip':'Payroll preview'?> · <?=$monthCaption?></h2>
  <p><?=h($r['payee']??$r['full_name'])?> · Employee #<?=$id?></p>
  <?php foreach (['Salary'=>money($r['salary']),'Hours'=>Attendance::hours($r['worked']).' / '.$r['hours_target'].'h',
    'Leave days recorded'=>$r['leave_days'],'Credited leave'=>Attendance::hours($r['credited']),
    'Shortfall · '.Attendance::hours($r['short'])=>money($r['withheld']),
    'Overtime · '.Attendance::hours($r['extra']).' at '.(int)$r['overtime_percent'].'%'=>money($r['overtime']),
    'Earned base'=>money($r['earned']),'Collections'=>money($r['collections']),'Commission ('.($r['rate']/100).'%)'=>money($r['commission']),
    'Bonus'=>money($r['bonus']),'Additional deduction'=>money($r['deduction']),'Net pay'=>money($r['net'])] as $key=>$value): ?>
    <div class="line"><?=$key?><b><?=$value?></b></div>
  <?php endforeach ?>
  <?php if ($r['expense_id']): ?><p><?=$r['spent_on']?> · <?=h($r['method'])?> · Expense #<?=$r['expense_id']?></p>
  <?php elseif ($ym<date('Y-m') && $r['state']==='Pending'): ?>
    <form method="post" class="stack" data-confirm="Confirm payment of <?=money($r['net'])?>? This locks the payslip and records an expense.">
      <?php action('payroll-pay',$id) ?><input type="hidden" name="month" value="<?=$ym?>"><input type="hidden" name="expected" value="<?=$r['net']?>">
      <label>Paid via<select name="method"><?php foreach (Expenses::METHODS as $method): ?><option><?=$method?></option><?php endforeach ?></select></label>
      <button>Record payment</button>
    </form>
  <?php else: ?><p>Check for open shifts and a positive balance. Payment opens after month end.</p><?php endif ?>
  <button class="link print"><?=icon('print')?> Print</button>
</dialog>
<?php endif; endforeach ?>
