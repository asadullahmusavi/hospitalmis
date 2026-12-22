<?php if ($access->can($v['arrived_at']?'care':'schedule') && $v['status']==='Booked' && substr($v['starts_at'],0,10)===$today && !$v['seated_at']): ?>
  <form method="post">
    <?php action($v['arrived_at']?'seat':'arrive',$id)?>
    <button class="queue-step"><?=$v['arrived_at']?'Seat patient':'Check in'?></button>
  </form>
<?php endif ?>
