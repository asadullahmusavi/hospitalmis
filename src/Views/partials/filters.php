<?php $totals=array_count_values(array_map([VisitQueue::class,'stage'],$visits)) ?>
<div class="filters">
  <button data-stage="" aria-pressed="true">All <b><?=count($visits)?></b></button>
  <?php foreach (['Booked','Waiting','In chair','Completed','Cancelled'] as $label): ?>
    <button data-stage="<?=$label?>" aria-pressed="false"><?=$label?> <b><?=$totals[$label]??0?></b></button>
  <?php endforeach ?>
  <select aria-label="Filter by dentist" data-dentist-filter>
    <option value="">All dentists</option>
    <?php foreach ($dentists as $dentist): ?>
      <option value="<?=$dentist['id']?>"><?=h($dentist['name'])?></option>
    <?php endforeach ?>
  </select>
</div>
