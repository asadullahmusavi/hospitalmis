<?php
$preview = $page === 'patients' && $tab === 'overview';
$heading = match ($page) {
    'patients'=>$preview ? 'Latest appointments' : 'Visit history', 'billing'=>'Treatment invoices',
    'home'=>'Today’s appointments', default=>date('l, j F Y', strtotime($day))
};
?>
<section class="panel records">
  <div class="panel-head">
    <h2><?=$heading?> <span class="counter"><?=count($visits)?></span></h2>
    <?php if ($page === 'home'): ?><a href="?p=schedule">Full schedule <?=icon('arrow')?></a>
    <?php elseif ($preview): ?><a href="?p=patients&amp;id=<?=$pid?>&amp;tab=history">All visits <?=icon('arrow')?></a>
    <?php elseif ($visits): ?><input type="search" data-filter placeholder="Search records" aria-label="Search records"><?php endif ?>
  </div>
  <?php if (!$visits): ?>
    <p class="no-results">No records yet.</p>
  <?php else: ?>
    <?php if ($page==='schedule') require __DIR__.'/filters.php' ?>
    <div class="scroll">
      <table>
        <thead><tr><th><?=$page==='home'?'Time':'Visit'?></th><th>Patient</th><th>Service</th><th>Dentist</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($visits as $v):
            $stage=VisitQueue::stage($v);
            $id=$v['id'];
            $bill=$v['bill'];
            $due=$v['fee']-$v['paid'];
          ?>
          <tr data-state="<?=$stage?>" data-dentist="<?=$v['dentist_id']?>">
            <td><?=date($page==='home'?'H:i':'d M Y · H:i',strtotime($v['starts_at']))?></td>
            <td><a class="identity" <?=$access->can('directory')?'href="?p=patients&amp;id='.$v['patient_id'].'"':''?>>
              <?=avatar($v['patient'],$v['patient_id'])?>
              <div><?=h($v['patient'])?><small><?=h($v['phone'])?></small></div>
            </a></td>
            <td><?=h($v['service'])?><?php if ($bill && ($access->can('care') || $access->can('billing'))): ?><small><?=money($v['fee'])?> · #<?=$bill?></small><?php endif ?></td>
            <td><?=h($v['dentist'])?></td>
            <td>
              <?php if ($bill && $page==='billing'): ?>
                <span class="badge <?=$due?'pending':'Completed'?>"><?=$due?money($due).' due':'Paid'?></span>
              <?php else: ?><span class="badge <?=str_replace(' ','',$stage)?>"><?=$stage?></span>
                <?php if ($stage==='Waiting' || $stage==='In chair'): ?>
                  <small>Since <?=date('H:i',strtotime($v['seated_at']??$v['arrived_at']))?></small>
                <?php endif ?><?php endif ?>
            </td>
            <td>
              <?php if ($v['status']==='Booked'): ?>
                <div class="actions">
                  <?php require __DIR__.'/queue.php' ?>
                  <button class="link" data-open="visit<?=$id?>">Manage <?=icon('arrow')?></button>
                </div>
                <?php if ($access->can('schedule') && !$v['arrived_at']) require __DIR__.'/move.php' ?>
                <?php require __DIR__.'/treatment.php' ?>
              <?php elseif ($bill && ($access->can('billing') || $access->can('care'))): ?>
                <button class="link" data-open="bill<?=$bill?>"><?=$due && $access->can('billing')?'View & pay':'View'?> <?=icon('arrow')?></button>
                <?php require __DIR__.'/invoice.php' ?>
              <?php else: ?>—<?php endif ?>
            </td>
          </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <p class="no-results" hidden>No matching records.</p>
  <?php endif ?>
</section>
