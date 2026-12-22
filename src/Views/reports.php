<?php
require __DIR__.'/partials/period.php';
$totals = $summary['totals'];
$metrics = [
    ['billing', 'Treatment fees', money($totals['billed'])],
    ['wallet', 'Collected', money($totals['received'])],
    ['expenses', 'Expenses', money($totals['spent'])],
    ['reports', 'Net cash flow', money($totals['net'])]
];
$peak = max(1, max(array_column($trend,'received')), max(array_column($trend,'spent')));
?>
<div class="report">
  <div class="paper-head"><?=brand()?><h1>Financial report</h1></div>
  <div class="report-period"><?=icon('schedule')?> <?=date('d M Y',strtotime($period->start))?> – <?=date('d M Y',strtotime($period->end))?> · Kabul time · AFN</div>
  <?php require __DIR__.'/partials/metrics.php' ?>
  <div class="finance-grid">
    <section class="panel cash-plot">
      <div class="row">
        <h2>Cash flow</h2>
        <div class="series-key"><span>Collected</span><span>Expenses</span></div>
      </div>
      <div class="plot-area">
        <div class="axis"><small><?=number_format($peak)?></small><small><?=number_format($peak/2)?></small><small>0</small></div>
        <div class="series">
          <?php foreach ($trend as $point):
              $hint = $point['from'].' – '.$point['to'].' · Collected '.money($point['received']).' · Expenses '.money($point['spent']);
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
      <small>Net cash flow includes treatment receipts and POS sales minus paid expenses, including payroll. Unpaid fees are excluded.</small>
    </section>
    <?php foreach (['spent'=>'Spending by category','received'=>'Collections by method','billed'=>'Fees by service'] as $key=>$titleText): ?>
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
  <section class="panel records daily">
    <div class="panel-head"><h2>Daily activity</h2><small>Fees by visit date · Cash flow by payment date</small></div>
    <div class="scroll">
      <table>
        <thead><tr><th>Date</th><th>Treatment fees</th><th>Collected</th><th>Expenses</th><th>Net cash flow</th></tr></thead>
        <tbody>
        <?php foreach (array_reverse($summary['daily']) as $date=>$row): ?>
          <tr><td><?=$date?></td><td><?=money($row['billed'])?></td><td><?=money($row['received'])?></td>
            <td><?=money($row['spent'])?></td><td class="amount"><?=money($row['received']-$row['spent'])?></td></tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <?php if (!$summary['daily']): ?><p class="no-results">No activity for this period.</p><?php endif ?>
  </section>
</div>
