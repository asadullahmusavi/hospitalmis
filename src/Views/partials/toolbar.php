<div class="actions">
  <?php if (in_array($page,['purchases','payroll','inventory','pos','attendance','expenses','billing','schedule'],true)): ?>
    <button type="button" class="secondary" data-print-page><?=icon('print')?> Print</button>
  <?php endif ?>
  <?php if ($page==='patients' && $pid && $access->can('care') && in_array($tab,['overview','history'],true)): ?>
    <button class="secondary" data-document><?=icon('print')?> <?=$tab==='history'?'Print history':'Print plan'?></button>
  <?php endif ?>
  <?php if ($page==='studio'): ?>
    <button class="secondary" data-document><?=icon('print')?> Print model</button>
    <?php if ($pid): ?><a class="button secondary" href="?p=patients&amp;id=<?=$pid?>">Patient record</a>
    <a class="button secondary" href="?p=patients&amp;id=<?=$pid?>&amp;tab=history">History</a>
    <?php else: ?><a class="button secondary" href="?p=home"><?=icon('home')?> Overview</a><?php endif ?>
  <?php elseif ($page==='purchases'): ?>
    <button class="secondary" data-open="supplier0"><?=icon('plus')?> New supplier</button>
    <button data-open="purchase"><?=icon('plus')?> Receive purchase</button>
  <?php elseif ($page==='inventory'): ?>
    <button data-open="item"><?=icon('plus')?> New item</button>
  <?php elseif (in_array($page,['payroll','pos','settings'],true)): ?>
  <?php elseif ($page==='admission'): ?>
    <a class="button secondary" href="?p=patients<?=$pid?'&id='.$pid:''?>">Cancel</a>
    <?php if ($access->can('care')): ?><button class="secondary" form="admission" name="open_studio" value="1"><?=icon('studio')?> Save & plan in 3D</button><?php endif ?>
    <button form="admission"><?=icon('check')?> <?=$pid?'Save changes':'Save patient'?></button>
  <?php elseif ($page==='reports'): ?>
    <a class="button secondary" href="?p=reports&amp;<?=h($period->query())?>&amp;csv=1"><?=icon('download')?> Export CSV</a>
    <button class="print"><?=icon('print')?> Print report</button>
  <?php elseif ($page==='expenses' || $page==='billing'): ?>
    <?php if ($access->can('reports')): ?><a class="button secondary" href="?p=reports<?=isset($period)?'&amp;'.h($period->query()):''?>"><?=icon('reports')?> View report</a><?php endif ?>
    <?php if ($access->can('expenses')): ?><button data-open="expense"><?=icon('plus')?> Add expense</button><?php endif ?>
  <?php elseif ($page==='staff'): ?>
    <a class="button secondary" href="?p=roles"><?=icon('roles')?> Role permissions</a>
    <button data-open="staff-save0"><?=icon('plus')?> Add employee</button>
  <?php elseif ($page==='roles'): ?>
    <button class="secondary" form="matrix" type="reset">Discard changes</button>
    <button form="matrix"><?=icon('save')?> Save permissions</button>
  <?php elseif ($page==='attendance'): ?>
    <a class="button secondary" href="?p=attendance&amp;day=<?=$day?>&amp;csv=1"><?=icon('download')?> Export <?=date('M Y',strtotime($day))?></a>
  <?php elseif ($page==='backups'): ?>
    <button class="secondary" data-open="recover"><?=icon('history')?> Restore backup</button>
    <button data-open="backup"><?=icon('plus')?> Create backup</button>
  <?php elseif ($page!=='clinic'): ?>
    <?php if ($access->can('intake')): ?>
      <a class="button secondary" href="?p=admission<?=$pid?'&id='.$pid:''?>"><?=icon($pid?'edit':'admission')?> <?=$pid?'Edit patient':'Add patient'?></a>
    <?php endif ?>
    <?php if ($access->can('schedule')): ?><button data-open="book"><?=icon('plus')?> Book appointment</button>
    <?php elseif ($access->can('reports')): ?><a class="button" href="?p=reports"><?=icon('reports')?> Financial reports</a><?php endif ?>
  <?php endif ?>
</div>
