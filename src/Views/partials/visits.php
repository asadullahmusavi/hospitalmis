<?php
$heading = match ($page) {
    'patients'=>'Visit history', 'billing'=>'Treatment invoices',
    'home'=>'Today’s appointments', default=>date('l, j F Y', strtotime($day))
};
?>
<section class="panel records">
  <div class="panel-head">
    <h2><?=$heading?> <span class="counter"><?=count($visits)?></span></h2>
    <?php if ($page === 'home'): ?><a href="?p=schedule">Full schedule <?=icon('arrow')?></a>
    <?php elseif ($visits): ?><input type="search" data-filter placeholder="Search records" aria-label="Search records"><?php endif ?>
  </div>
  <?php if (!$visits): ?>
    <p class="no-results">No records yet.</p>
  <?php else: ?>
    <div class="scroll">
      <table>
        <thead><tr><th><?=$page==='home'?'Time':'Visit'?></th><th>Patient</th><th>Service</th><th>Dentist</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($visits as $v):
            $id=$v['id'];
            $bill=$v['bill'];
            $due=$v['fee']-$v['paid'];
          ?>
          <tr>
            <td><?=date($page==='home'?'H:i':'d M Y · H:i',strtotime($v['starts_at']))?></td>
            <td><a class="identity" href="?p=patients&id=<?=$v['patient_id']?>">
              <?=avatar($v['patient'],$v['patient_id'])?>
              <div><?=h($v['patient'])?><small><?=h($v['phone'])?></small></div>
            </a></td>
            <td><?=h($v['service'])?><?php if ($bill): ?><small><?=money($v['fee'])?> · #<?=$bill?></small><?php endif ?></td>
            <td><?=h($v['dentist'])?></td>
            <td>
              <?php if ($bill && $page==='billing'): ?>
                <span class="badge <?=$due?'pending':'Completed'?>"><?=$due?money($due).' due':'Paid'?></span>
              <?php else: ?><span class="badge <?=$v['status']?>"><?=$v['status']?></span><?php endif ?>
            </td>
            <td>
              <?php if ($v['status']==='Booked'): ?>
                <button class="link" data-open="visit<?=$id?>">Manage <?=icon('arrow')?></button>
                <?php require __DIR__.'/treatment.php' ?>
              <?php elseif ($bill): ?>
                <button class="link" data-open="bill<?=$bill?>"><?=$due?'View & pay':'View'?> <?=icon('arrow')?></button>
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
