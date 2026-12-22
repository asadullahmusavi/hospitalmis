<?php
$payments=[];
if ($page==='billing'||$pid) {
    $sql='SELECT p.* FROM payments p JOIN treatments t ON t.id=p.treatment_id JOIN appointments a ON a.id=t.appointment_id';
    if ($pid) $sql.=' WHERE a.patient_id=?';
    foreach ($db->query($sql.' ORDER BY p.id DESC',$pid?[$pid]:[]) as $payment) {
        $payments[$payment['treatment_id']][]=$payment;
    }
}
?>
<section class="panel">
<div class="row"><h2><?= $pid?'Visit history':($page==='billing'?'Treatment invoices':($page==='home'?'Today’s appointments':date('j F Y',strtotime($day))))?></h2>
<?php if ($page==='home'): ?><a href="?p=schedule">Full schedule →</a><?php else: ?><input type="search" placeholder="Search records" aria-label="Search records"><?php endif ?></div>
<?php if (!$visits): ?><p>No records yet.</p><?php else: ?>
<div class="scroll"><table><thead><tr><th><?=$page==='home'?'Time':'Visit'?></th><th>Patient</th><th>Service</th><th>Dentist</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($visits as $v): $id=$v['id'];$bill=$v['bill'];$due=$v['fee']-$v['paid']; ?>
<tr><td><?=date($page==='home'?'H:i':'d M Y · H:i',strtotime($v['starts_at']))?></td>
<td><a href="?p=patients&id=<?=$v['patient_id']?>"><?=h($v['patient'])?></a><small><?=h($v['phone'])?></small></td>
<td><?=h($v['service'])?><?php if ($bill): ?><small><?=money($v['fee'])?> · #<?=$bill?></small><?php endif ?></td>
<td><?=h($v['dentist'])?></td>
<td><?php if ($bill && $page==='billing'): ?><span class="badge <?=$due?'pending':'Completed'?>"><?=$due?money($due).' due':'Paid'?></span>
<?php else: ?><span class="badge <?=$v['status']?>"><?=$v['status']?></span><?php endif ?></td>
<td>
<?php if ($v['status']==='Booked'): ?>
<button class="link" data-open="visit<?=$id?>">Manage</button>
<dialog id="visit<?=$id?>"><h2><?=h($v['patient'])?></h2><p><?=h($v['service'])?> · <?=$v['starts_at']?></p>
<p>Allergies · <?=h($v['allergies']?:'Unknown')?></p>
<?php if ($v['starts_at']<=date('Y-m-d H:i:s')): ?>
<form method="post" class="stack"><?php action('complete',$id)?>
<label>Tooth (FDI, optional)<input name="tooth" maxlength="2" placeholder="e.g. 16"></label>
<label>Treatment notes<textarea name="notes" required maxlength="5000"></textarea></label>
<label>Final fee (AFN)<input required name="fee" type="number" min="0" value="<?=$v['price']?>"></label>
<button>Complete visit & create invoice</button></form>
<?php else: ?><p>Record treatment once the appointment starts.</p><?php endif ?>
<form method="post" data-confirm="Cancel this appointment and release its time slot?"><?php action('cancel',$id)?><button class="link danger">Cancel appointment</button></form></dialog>
<?php elseif ($bill): ?>
<button class="link" data-open="bill<?=$bill?>"><?=$due?'View & pay':'View'?></button>
<dialog id="bill<?=$bill?>"><h2>Invoice #<?=$bill?></h2><p><?=h($v['patient'])?> · <?=h($v['service'])?></p><small><?=$v['starts_at']?> · <?=h($v['dentist'])?></small>
<p><?= $v['tooth']?'Tooth '.h($v['tooth']).' · ':''?><?=nl2br(h($v['notes']))?></p>
<div class="line">Fee <b><?=money($v['fee'])?></b></div>
<div class="line">Paid <b><?=money($v['paid'])?></b></div>
<div class="line">Outstanding <b><?=money($due)?></b></div>
<?php foreach ($payments[$bill]??[] as $p): ?><p>#<?=$p['id']?> · <?=$p['paid_at']?> · <?=$p['method']?> · <?=money($p['amount'])?></p><?php endforeach ?>
<?php if ($due): ?><form class="stack" method="post" data-confirm="Record this payment?"><?php action('pay',$bill)?>
<label>Payment (AFN)<input type="number" min="1" max="<?=$due?>" value="<?=$due?>" required name="amount"></label>
<label>Method<select name="method"><option>Cash</option><option>Card</option><option>Transfer</option></select></label>
<button>Record payment</button></form><?php endif ?>
<button class="link print" type="button">Print invoice</button></dialog>
<?php else: ?>—<?php endif ?>
</td></tr>
<?php endforeach ?></tbody></table></div><?php endif ?></section>
