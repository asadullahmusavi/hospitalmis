<section class="panel records chronology">
  <div class="panel-head">
    <h2><?=icon('history')?> Procedure history</h2>
    <div class="actions">
      <input type="search" data-filter aria-label="Search procedure history" placeholder="Procedure or FDI number">
      <a class="button secondary" href="?p=studio&amp;id=<?=$pid?>">Plan in 3D</a>
    </div>
  </div>
  <div class="filters"><?php foreach (['','Planned','Booked','Completed','Cancelled','Withdrawn'] as $state): ?>
    <button data-stage="<?=$state?>"><?=$state?:'All'?></button><?php endforeach ?></div>
  <div class="scroll"><table>
    <thead><tr><th>Recorded</th><th>Procedure &amp; service</th><th>FDI teeth</th><th>Follow-up</th><th>Estimate</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($timeline as $record): ?>
      <tr data-state="<?=h($record['status'])?>">
        <td>#<?=$record['id']?> · <?=h(substr($record['created_at'],0,10))?><small><?=h($record['username'])?></small></td>
        <td class="wrap-cell">
          <?php if ($record['model']): ?><a href="?p=studio&amp;id=<?=$pid?>&amp;item=<?=$record['id']?>"><?=h(StudioPlan::MODELS[$record['model']])?></a><br><?php endif ?>
          <?=h($record['service'])?><small><?=h($record['notes'])?></small>
        </td>
        <td class="wrap-cell"><?=h($record['teeth']?:'General')?></td>
        <td><?=$record['due_on']?></td><td><?=money($record['estimate'])?></td>
        <td><span class="badge <?=$record['withdrawn_at']?'Cancelled':h($record['status'])?>"><?=h($record['status'])?></span>
        <?php if ($record['appointment_id']): ?><small>Visit #<?=$record['appointment_id']?></small><?php endif ?></td>
      </tr>
    <?php endforeach ?></tbody>
  </table></div>
  <p class="no-results" hidden>No matching procedures.</p>
</section>
