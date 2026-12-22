<?php
require __DIR__.'/partials/period.php';
$paid = array_filter($expenses, static fn($e)=>!$e['voided_at']);
$amounts = array_column($paid,'amount');
$metrics = [
    ['expenses', 'Expenses paid', money(array_sum($amounts))],
    ['billing', 'Payments', count($paid)],
    ['wallet', 'Largest expense', money($amounts ? max($amounts) : 0)]
];
require __DIR__.'/partials/metrics.php';
?>
<section class="panel records">
  <div class="panel-head">
    <h2>Expense ledger</h2>
    <input data-filter type="search" placeholder="Search payees or references" aria-label="Search expenses">
  </div>
  <div class="filters">
    <?php foreach ([''=>'All','Paid'=>'Paid','Void'=>'Voided'] as $state=>$text): ?>
      <button data-stage="<?=$state?>" aria-pressed="<?=$state===''?'true':'false'?>"><?=$text?></button>
    <?php endforeach ?>
    <select aria-label="Filter by category" data-category-filter>
      <option value="">All categories</option>
      <?php foreach (Expenses::CATEGORIES as $category): ?><option><?=$category?></option><?php endforeach ?>
    </select>
  </div>
  <div class="scroll">
    <table>
      <thead><tr><th>Paid on</th><th>Payee</th><th>Category</th><th>Method</th><th>Amount</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($expenses as $entry): $isVoid = (bool)$entry['voided_at']; ?>
          <tr data-category="<?=h($entry['category'])?>" data-state="<?=$isVoid?'Void':'Paid'?>">
            <td><?=h($entry['spent_on'])?><small>#<?=$entry['id']?></small></td>
            <td class="wrap-cell"><b><?=h($entry['payee'])?></b>
              <small><?=h($entry['description'])?></small>
              <?php if ($isVoid): ?><small>Voided <?=h($entry['voided_at'])?> · <?=h($entry['void_reason'])?></small><?php endif ?>
            </td>
            <td><?=h($entry['category'])?></td><td><?=h($entry['method'])?></td>
            <td class="amount"><?=money($entry['amount'])?></td>
            <td><span class="badge <?=$isVoid?'Cancelled':'Completed'?>"><?=$isVoid?'Void':'Paid'?></span></td>
            <td><?php if (!$isVoid && !$entry['locked']): ?>
              <button class="link" data-open="void-expense<?=$entry['id']?>">Void</button>
              <?php $voidTask='void-expense'; $voidId=$entry['id']; $subject='expense'; require __DIR__.'/partials/void.php'; ?>
            <?php endif ?></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <p class="no-results" <?=$expenses?'hidden':''?>><?=$expenses?'No matching expenses.':'No expenses in this period.'?></p>
</section>
