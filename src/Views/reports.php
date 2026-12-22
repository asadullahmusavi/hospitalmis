<?php
require __DIR__.'/partials/period.php';
$totals=$summary['totals'];
$curve=FinanceDashboard::cumulative($trend);
$mix=FinanceDashboard::share($summary['groups']['billed']);
$peak=max(1,max(array_column($trend,'received')),max(array_column($trend,'spent')));
$cards=['net'=>['reports','Net cash flow'],'received'=>['wallet','Collected'],'spent'=>['expenses','Cash outflows'],'billed'=>['billing','Treatment fees']];
?>
<div class="report ledger-report">
  <div class="paper-head"><?=brand()?><h1>Financial report</h1><small><?=date('d M Y H:i')?> · <?=h($me['full_name'])?></small></div>
  <div class="report-period"><?=icon('schedule')?> <?=date('d M Y',strtotime($period->start))?> – <?=date('d M Y',strtotime($period->end))?> · Kabul · AFN
    <?php if ($comparison): ?><span>Compared with <?=date('d M Y',strtotime($comparison['period']->start))?> – <?=date('d M Y',strtotime($comparison['period']->end))?></span><?php endif ?>
  </div>
  <div class="metrics money-cards">
    <?php foreach ($cards as $key=>[$symbol,$label]): ?>
      <section class="panel money-card">
        <div class="row"><b><?=h($label)?></b><?=icon($symbol)?></div>
        <strong><?=money($totals[$key])?></strong>
        <?php if ($comparison): $diff=$totals[$key]-$comparison['totals'][$key]; ?>
          <small class="<?=$diff==0?'flat':(($key==='spent'?-$diff:$diff)>0?'up':'down')?>"><?=$diff==0?'No change':($diff>0?'+':'').number_format($diff).' AFN'?> vs prior</small>
        <?php endif ?>
        <?php if ($key==='net'): ?>
          <svg class="net-curve" viewBox="0 0 300 60" preserveAspectRatio="none" role="img" aria-label="Cumulative net cash flow">
            <line x1="0" x2="300" y1="<?=$curve['zero']?>" y2="<?=$curve['zero']?>" stroke="#ffffff80" stroke-dasharray="4 5"/>
            <polyline points="<?=$curve['line']?>" fill="none" stroke="#7ef0dd" stroke-width="3"/>
          </svg>
        <?php endif ?>
      </section>
    <?php endforeach ?>
  </div>
  <div class="finance-nav">
    <?php foreach (['summary'=>'Overview','balances'=>'Balances','retail'=>'Retail margin','daily'=>'Daily ledger'] as $key=>$label): ?>
      <button data-section="<?=$key?>"><?=$label?></button>
    <?php endforeach ?>
  </div>
  <div class="finance-grid" data-sheet="summary">
    <section class="panel cash-plot">
      <div class="row">
        <h2>Cash flow</h2>
        <div class="series-key"><span>Collected</span><span>Outflows</span></div>
      </div>
      <div class="plot-area">
        <div class="axis"><small><?=number_format($peak)?></small><small><?=number_format($peak/2)?></small><small>0</small></div>
        <div class="series">
          <?php foreach ($trend as $point):
            $hint=$point['from'].' – '.$point['to'].' · Collected '.money($point['received']).' · Outflows '.money($point['spent']);
          ?>
            <div class="bucket" tabindex="0" aria-label="<?=h($hint)?>">
              <div class="bar-pair">
                <i style="height:<?=100*$point['received']/$peak?>%"></i>
                <i style="height:<?=100*$point['spent']/$peak?>%"></i>
              </div>
              <small><?=date('j M',strtotime($point['from']))?></small>
              <div class="bar-hint"><?=h($hint)?></div>
            </div>
          <?php endforeach ?>
        </div>
      </div>
      <small>Receipts include treatment payments and POS sales. Outflows include refunds and paid expenses.</small>
    </section>
    <section class="panel fee-share">
      <h2>Fees by service</h2>
      <div class="fee-mix">
        <div class="fee-ring" style="--arcs:<?=$mix['arcs']?>"><div><b><?=count($mix['groups'])?></b><small>Services</small></div></div>
        <div class="fee-list">
          <?php foreach ($mix['groups'] as $group): ?>
            <div style="--segment:<?=$group['color']?>"><span><?=h($group['label'])?></span><b><?=number_format($group['value'])?></b><small><?=$group['percent']?>%</small></div>
          <?php endforeach ?>
          <?php if (!$mix['groups']): ?><small>No billed visits</small><?php endif ?>
        </div>
      </div>
      <small>Based on visit dates. Includes unpaid fees.</small>
    </section>
  </div>
  <div class="balance-strip panel" data-sheet="summary">
    <?php foreach (['Unpaid treatments'=>array_sum($summary['receivables']),'Supplier balances'=>array_sum($summary['aging']),'Overdue to suppliers'=>array_sum($summary['aging'])-$summary['aging']['Not overdue'],'Retail gross margin'=>array_sum(array_column($summary['retail'],'margin'))] as $label=>$amount): ?>
      <div><small><?=$label?></small><b><?=money($amount)?></b></div>
    <?php endforeach ?>
  </div>
  <div class="finance-grid channels" data-sheet="summary">
    <?php foreach (['received'=>'Collections by method','spent'=>'Outflows by category'] as $key=>$titleText): ?>
      <section class="panel breakdown">
        <div class="row"><h2><?=$titleText?></h2><b><?=money($totals[$key])?></b></div>
        <?php foreach ($summary['groups'][$key] as $label=>$value): ?>
          <div class="amount-row">
            <div class="row"><span><?=h($label)?></span><b><?=number_format($value)?></b></div>
            <div><i class="<?=$key?>" style="width:<?=100*$value/max(1,$totals[$key])?>%"></i></div>
          </div>
        <?php endforeach ?>
        <?php if (!$summary['groups'][$key]): ?><p class="no-results">No activity for this period.</p><?php endif ?>
      </section>
    <?php endforeach ?>
  </div>
  <section class="panel records daily" data-sheet="balances">
    <div class="panel-head"><h2>Unpaid treatment fees · <?=$period->end?></h2><b><?=money(array_sum($summary['receivables']))?></b></div>
    <div class="aging">
      <?php foreach ($summary['receivables'] as $bucket=>$balance): ?>
        <div><small><?=$bucket?></small><strong><?=money($balance)?></strong>
          <meter aria-label="<?=$bucket?>" value="<?=$balance?>" max="<?=max(1,array_sum($summary['receivables']))?>"></meter>
        </div>
      <?php endforeach ?>
    </div>
    <div class="matrix-note">Age is measured from the visit date. Payments after this date range are excluded.</div>
  </section>
  <section class="panel records daily" data-sheet="balances">
    <div class="panel-head"><h2>Supplier balances · <?=$period->end?></h2><b><?=money(array_sum($summary['aging']))?></b></div>
    <div class="aging">
      <?php foreach ($summary['aging'] as $bucket=>$balance): ?>
        <div><small><?=$bucket?></small><strong><?=money($balance)?></strong>
          <meter aria-label="<?=$bucket?>" value="<?=$balance?>" max="<?=max(1,array_sum($summary['aging']))?>"></meter>
        </div>
      <?php endforeach ?>
    </div>
  </section>
  <section class="panel records daily" data-sheet="retail">
    <div class="panel-head"><h2>Retail gross margin</h2><b><?=money(array_sum(array_column($summary['retail'],'margin')))?></b></div>
    <div class="scroll"><table>
      <thead><tr><th>Product</th><th>Gross sales</th><th>Refunds</th><th>Net sales</th><th>Cost of sales</th><th>Gross margin</th></tr></thead>
      <tbody><?php foreach ($summary['retail'] as $product): ?>
        <tr><td><?=h($product['name'])?><small><?=h($product['sku'])?></small></td>
          <td><?=money($product['gross'])?></td><td><?=money($product['refunds'])?></td>
          <td><?=money($product['gross']-$product['refunds'])?></td><td><?=money($product['cost'])?></td>
          <td class="<?=$product['margin']<0?'warning-text':'positive-text'?>"><?=money($product['margin'])?></td></tr>
      <?php endforeach ?></tbody>
    </table></div>
    <?php if (!$summary['retail']): ?><p class="no-results">No sales or returns during this period.</p><?php endif ?>
    <div class="matrix-note">Net retail sales less batch costs. Only restocked returns reverse cost. Operating expenses are excluded.</div>
  </section>
  <section class="panel records daily" data-sheet="daily">
    <div class="panel-head"><h2>Daily activity</h2><small>Fees by visit date · Cash flow by payment date</small></div>
    <div class="scroll">
      <table>
        <thead><tr><th>Date</th><th>Treatment fees</th><th>Collected</th><th>Outflows</th><th>Net cash flow</th></tr></thead>
        <tbody>
        <?php foreach (array_reverse($summary['daily']) as $date=>$row): ?>
          <tr><td><?=$date?></td><td><?=money($row['billed'])?></td><td><?=money($row['received'])?></td>
            <td><?=money($row['spent'])?></td><td class="<?=$row['received']<$row['spent']?'warning-text':'amount'?>"><?=money($row['received']-$row['spent'])?></td></tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <?php if (!$summary['daily']): ?><p class="no-results">No activity for this period.</p><?php endif ?>
  </section>
</div>
