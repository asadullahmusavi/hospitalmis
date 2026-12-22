<?php
$balances=[];
$overdue=0;
foreach ($invoices as &$bill) {
    $vendor=$bill['supplier_id'];
    $balances[$vendor]=($balances[$vendor]??0)+$bill['balance'];
    $bill['state']=!$bill['balance']?'Paid':($bill['due_on']<$today?'Overdue':($bill['balance']<$bill['total']?'Partial':'Open'));
    if ($bill['state']==='Overdue') $overdue+=$bill['balance'];
}
unset($bill);
$active=array_filter($suppliers,fn($s)=>$s['active']);
$metrics=[
    ['staff','Active suppliers',count($active)],['purchases','Total purchased',money(array_sum(array_column($invoices,'total')))],
    ['wallet','Outstanding',money(array_sum($balances))],['clock','Overdue',money($overdue)]
];
require __DIR__.'/partials/metrics.php';
?>
<div class="casebar"><div class="case-nav">
  <?php foreach (['invoices'=>'Purchase invoices','suppliers'=>'Supplier directory'] as $key=>$caption): ?>
    <a href="?p=purchases&amp;view=<?=$key?>" <?=$key===$view?'aria-current="page"':''?>><?=$caption?></a>
  <?php endforeach ?>
</div></div>
<section class="panel records">
  <div class="panel-head">
    <h2><?=icon('purchases')?> <?=$view==='invoices'?'Invoice register':'Suppliers'?></h2>
    <input type="search" data-filter placeholder="<?=$view==='invoices'?'Invoice or supplier':'Name, address or phone'?>" aria-label="Search purchases">
  </div>
  <div class="filters">
    <?php foreach ($view==='invoices'?['','Open','Overdue','Partial','Paid']:['','Active','Inactive'] as $state): ?>
      <button data-stage="<?=$state?>"><?=$state?:'All'?></button>
    <?php endforeach ?>
    <?php if ($view==='invoices'): ?>
      <select data-category-filter aria-label="Filter supplier"><option value="">All suppliers</option>
        <?php foreach ($suppliers as $s): ?><option value="<?=$s['id']?>"><?=h($s['name'])?></option><?php endforeach ?>
      </select>
    <?php endif ?>
  </div>
  <div class="scroll"><table>
    <?php if ($view==='invoices'): ?>
      <thead><tr><th>Invoice</th><th>Supplier</th><th>Due date</th><th>Total</th><th>Balance</th><th>Status</th><th>Action</th></tr></thead>
      <tbody><?php foreach ($invoices as $bill): ?>
        <tr data-state="<?=$bill['state']?>" data-category="<?=$bill['supplier_id']?>">
          <td><b><?=h($bill['invoice'])?></b><small><?=$bill['received_on']?> · #<?=$bill['id']?></small></td>
          <td><?=h($bill['name'])?></td><td><?=$bill['due_on']?></td><td><?=money($bill['total'])?></td>
          <td class="amount"><?=money($bill['balance'])?></td>
          <td><span class="badge <?=match($bill['state']){'Paid'=>'Completed','Overdue'=>'Cancelled',default=>'pending'}?>"><?=$bill['state']?></span></td>
          <td><button class="link" data-open="settle<?=$bill['id']?>"><?=$bill['balance']?'Review & pay':'View'?></button></td>
        </tr>
      <?php endforeach ?></tbody>
    <?php else: ?>
      <thead><tr><th>Supplier</th><th>Phone</th><th>Address</th><th>Outstanding</th><th>Status</th><th>Action</th></tr></thead>
      <tbody><?php foreach ($suppliers as $s): $state=$s['active']?'Active':'Inactive'; ?>
        <tr data-state="<?=$state?>">
          <td><div class="identity"><?=avatar($s['name'],$s['id'])?><?=h($s['name'])?></div></td>
          <td><?=h($s['phone'])?></td><td class="wrap-cell"><?=h($s['address'])?></td><td><?=money($balances[$s['id']]??0)?></td>
          <td><span class="badge <?=$s['active']?'Completed':'pending'?>"><?=$state?></span></td>
          <td><button class="link" data-open="supplier<?=$s['id']?>">Edit</button></td>
        </tr>
      <?php endforeach ?></tbody>
    <?php endif ?>
  </table></div>
  <p class="no-results" hidden><?=$suppliers?'No matching records.':'Create your first supplier to start receiving stock.'?></p>
</section>
<?php foreach ([['id'=>0],...$suppliers] as $s): ?>
<dialog id="supplier<?=$s['id']?>">
  <h2><?=$s['id']?'Edit':'New'?> supplier</h2>
  <form method="post" class="stack">
    <?php action('supplier',$s['id']) ?>
    <label>Supplier name<input name="name" value="<?=h($s['name']??'')?>" maxlength="100" required></label>
    <label>Phone<input type="tel" name="phone" value="<?=h($s['phone']??'')?>" maxlength="40" required></label>
    <label>Address<input name="address" value="<?=h($s['address']??'')?>" maxlength="150"></label>
    <?php if ($s['id']): ?><label>Status<select name="active"><option value="1">Active</option>
      <option value="0" <?=$s['active']?'':'selected'?>>Inactive</option></select></label><?php endif ?>
    <button>Save supplier</button>
  </form>
</dialog>
<?php endforeach ?>
<dialog id="purchase">
  <h2><?=icon('purchases')?> Receive purchase</h2>
  <?php if (!$active || !$stock): ?>
    <p>Add an active supplier and create at least one inventory product first.</p>
    <?php if ($access->can('inventory')): ?><a href="?p=inventory">Open inventory</a><?php endif ?>
  <?php else: ?>
  <form method="post" class="stack" id="purchase-form" data-confirm="Receive these batches and record the invoice balance?">
    <?php action('purchase') ?><input type="hidden" name="expected">
    <div class="pair">
      <label>Supplier<select required name="supplier"><option value="">Select supplier</option>
        <?php foreach ($active as $s): ?><option value="<?=$s['id']?>"><?=h($s['name'])?></option><?php endforeach ?>
      </select></label>
      <label>Invoice reference<input required name="invoice" maxlength="50"></label>
      <label>Received on<input type="date" name="received" required value="<?=$today?>" max="<?=$today?>"></label>
      <label>Payment due<input type="date" name="due" required value="<?=$today?>"></label>
    </div>
    <div class="row"><h3>Stock batches</h3><button class="secondary" type="button" id="add-batch">+ Add batch</button></div>
    <template id="batch-template">
      <div class="purchase-line">
        <label>Product<select data-field="id" required><option value="">Select product</option>
          <?php foreach ($stock as $product): ?><option value="<?=$product['id']?>"><?=h($product['name'].' · '.$product['sku'])?></option><?php endforeach ?>
        </select></label>
        <label>Batch<input data-field="batch" maxlength="50" required></label>
        <label>Expiry<input type="date" data-field="expires"></label>
        <label>Units<input type="number" data-field="quantity" min="1" value="1" required></label>
        <label>Unit cost (AFN)<input type="number" data-field="cost" min="1" required></label>
        <button class="secondary" type="button" aria-label="Remove batch">×</button>
      </div>
    </template>
    <div id="batches"></div>
    <div class="purchase-total row"><div><b>Invoice total</b><small>Record payments after receiving stock.</small></div><strong id="invoice-total" aria-live="polite"></strong></div>
    <button>Receive stock</button>
  </form>
  <?php endif ?>
</dialog>
<?php foreach ($invoices as $bill): ?>
<dialog class="paper" id="settle<?=$bill['id']?>">
  <?=brand()?><h2>Invoice <?=h($bill['invoice'])?></h2>
  <p><?=h($bill['name'])?> · <?=$bill['received_on']?></p>
  <?php foreach ($details[$bill['id']] as $line): ?>
    <div class="line"><span><?=h($line['name'])?><small><?=h($line['batch'])?> · <?=$line['units']?> × <?=money($line['cost'])?></small></span>
      <b><?=money($line['units']*$line['cost'])?></b></div>
  <?php endforeach ?>
  <div class="line">Invoice total<b><?=money($bill['total'])?></b></div>
  <?php foreach ($installments[$bill['id']]??[] as $payment): ?>
    <div class="line"><small><?=$payment['spent_on']?> · <?=h($payment['method'])?> · Expense #<?=$payment['id']?></small>
      <span><?=money($payment['amount'])?></span></div>
  <?php endforeach ?>
  <div class="line">Paid<b><?=money($bill['total']-$bill['balance'])?></b></div>
  <div class="line">Due <?=$bill['due_on']?><b><?=money($bill['balance'])?></b></div>
  <?php if ($bill['balance']): ?>
  <form class="stack" method="post" data-confirm="Record this payment in expenses?">
    <?php action('settle',$bill['id']) ?><input type="hidden" name="key" value="<?=bin2hex(random_bytes(16))?>">
    <div class="pair">
      <label>Payment today (AFN)<input type="number" min="1" name="amount" max="<?=$bill['balance']?>" value="<?=$bill['balance']?>" required></label>
      <label>Paid via<select name="method"><?php foreach (Expenses::METHODS as $method): ?><option><?=$method?></option><?php endforeach ?></select></label>
    </div>
    <button>Record supplier payment</button>
  </form>
  <?php endif ?>
  <button class="link print">Print invoice</button>
</dialog>
<?php endforeach ?>
