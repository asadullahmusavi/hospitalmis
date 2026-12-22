<?php
$active = array_filter($items, static fn($item)=>$item['status']!=='Completed');
$completed = count($items)-count($active);
$progress = $items ? round(100*$completed/count($items)) : 0;
?>
<section class="panel plan">
  <div class="panel-head">
    <h2><?=icon('note')?> Treatment plan <span class="counter"><?=count($active)?> open</span></h2>
    <div class="actions"><a href="?p=studio&amp;id=<?=$pid?>" class="button"><?=icon('studio')?> Plan in 3D</a>
    <button class="secondary" data-open="plan"><?=icon('plus')?> Add plan item</button></div>
  </div>
  <?php if ($items): ?>
    <div class="plan-summary">
      <progress max="100" value="<?=$progress?>" aria-label="Treatment progress"></progress>
      <span><?=$completed?> of <?=count($items)?> completed</span>
      <span>Remaining estimate <b><?=money(array_sum(array_column($active,'estimate')))?></b></span>
    </div>
    <?php foreach ($items as $item): ?>
      <div class="plan-line">
        <div>
          <b><?=h($item['service'])?></b>
          <?php if ($item['model']): ?><small><a href="?p=studio&amp;id=<?=$pid?>&amp;item=<?=$item['id']?>"><?=h(StudioPlan::MODELS[$item['model']])?> · Open in 3D</a></small><?php endif ?>
          <small><?=$item['teeth'] ? 'FDI '.h($item['teeth']) : 'General visit'?></small>
          <?php if ($item['notes']): ?><p><?=h($item['notes'])?></p><?php endif ?>
        </div>
        <div><?=money($item['estimate'])?><small>Estimate</small></div>
        <div>
          <?php if ($item['starts_at'] && $access->can('schedule')): ?>
            <a href="?p=schedule&day=<?=substr($item['starts_at'],0,10)?>"><?=date('d M Y · H:i',strtotime($item['starts_at']))?></a>
          <?php else: ?>
            <?=$item['starts_at']?'Booked':'Due'?> <?=date('d M Y',strtotime($item['starts_at']??$item['due_on']))?>
          <?php endif ?>
          <small><?=$item['status']?></small>
        </div>
        <div class="actions">
          <?php if (!$item['appointment_id']): ?>
            <?php require __DIR__.'/plan-book.php' ?>
            <form method="post" data-confirm="Withdraw this unscheduled service from the plan?">
              <?php action('withdraw',$item['id'])?>
              <button class="bare" title="Withdraw plan item" aria-label="Withdraw plan item"><?=icon('close')?></button>
            </form>
          <?php else: ?>
            <span class="badge <?=$item['status']?>"><?=$item['status']?></span>
          <?php endif ?>
        </div>
      </div>
    <?php endforeach ?>
  <?php else: ?>
    <p class="no-results">Add a proposed service, estimate and follow-up date.</p>
  <?php endif ?>
</section>
<dialog id="plan">
  <h2><?=icon('note')?> Add plan item</h2>
  <p><?=h($person['name'])?> · #<?=$pid?></p>
  <form class="stack" method="post">
    <?php action('plan') ?>
    <label>Proposed service
      <select required name="service">
        <option value="">Choose service</option>
        <?php foreach ($services as $service): ?>
          <option value="<?=$service['id']?>" data-price="<?=$service['price']?>"><?=h($service['name'])?></option>
        <?php endforeach ?>
      </select>
    </label>
    <div>
      <label>Teeth (optional)<input name="tooth" placeholder="FDI numbers, e.g. 16, 21" maxlength="210"></label>
      <?php if ($person['teeth']): ?>
        <div class="chips">
          <?php foreach ($person['teeth'] as $code): $finding=$person['findings'][$code]??'Review'; ?>
            <button type="button" data-plan-tooth="<?=$code?>" data-finding="<?=$finding?>" aria-pressed="false"><?=$code?> · <?=h($finding)?></button>
          <?php endforeach ?>
        </div>
      <?php endif ?>
    </div>
    <div class="pair">
      <label>Estimate (AFN)<input required type="number" name="estimate" min="0" max="99999999"></label>
      <label>Follow-up date<input type="date" name="due" value="<?=$today?>" required></label>
    </div>
    <label>Plan notes<textarea name="notes" maxlength="500" rows="2" dir="auto"></textarea></label>
    <small>Only completed visits create invoices.</small>
    <button>Add to plan</button>
  </form>
</dialog>
