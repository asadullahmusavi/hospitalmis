<?php
require __DIR__.'/partials/stock-tabs.php';
$metrics=[
 ['inventory','Products',count($stock)],['followups','At reorder level',count(array_filter($stock,fn($s)=>$s['available']<=$s['reorder_level']))],
 ['clock','Expired batches',count(array_filter($lots,fn($l)=>$l['days_left']<0))],
 ['wallet','Usable stock at cost',money(array_sum(array_column($stock,'worth')))]
];
require __DIR__.'/partials/metrics.php';
$columns=match($view){
 'lots'=>['Product','Batch','Expiry','Remaining','Unit cost','Status','Action'],
 'history'=>['Time','Product','Batch','Change','Reason','By'],
 default=>['Product','Category','Available','Minimum','Retail price','Status','Action']
};
?>
<section class="panel records">
  <div class="panel-head"><h2><?=icon('inventory')?> <?=$tabs[$view]??'Products'?></h2><input type="search" data-filter placeholder="Name, batch or SKU" aria-label="Search stock"></div>
  <div class="filters">
    <?php foreach (match($view){'lots'=>['','Expired','Expiring','Usable'],'history'=>['','In','Out'],default=>['','Available','Low','Empty']} as $state): ?>
      <button data-stage="<?=$state?>"><?=$state?:'All'?></button>
    <?php endforeach ?>
    <?php if ($view==='items'): ?><select data-category-filter aria-label="Category"><option value="">All categories</option>
      <?php foreach (array_unique(array_column($stock,'category')) as $cat): ?><option><?=h($cat)?></option><?php endforeach ?></select><?php endif ?>
  </div>
  <div class="scroll"><table><thead><tr><?php foreach ($columns as $column): ?><th><?=$column?></th><?php endforeach ?></tr></thead><tbody>
  <?php if ($view==='history'): foreach ($moves as $m): ?>
    <tr data-state="<?=$m['delta']>0?'In':'Out'?>"><td><?=$m['moved_at']?></td><td><?=h($m['name'])?><small><?=h($m['sku'])?></small></td><td><?=h($m['batch'])?></td>
      <td><?=sprintf('%+d',$m['delta'])?></td><td class="wrap-cell"><?=h($m['reason'])?> <?=$m['sale_id']?'#'.$m['sale_id']:''?></td><td><?=h($m['username'])?></td></tr>
  <?php endforeach; elseif ($view==='lots'): foreach ($lots as $l):
    $state=$l['days_left']<0?'Expired':($l['days_left']!==null && $l['days_left']<=30?'Expiring':'Usable'); ?>
    <tr data-state="<?=$state?>"><td><?=h($l['name'])?><small><?=h($l['sku'])?></small></td><td><?=h($l['batch'])?></td><td><?=$l['expires']??'Undated'?></td>
      <td><?=$l['quantity']?> <?=h($l['unit'])?></td><td><?=money($l['cost'])?></td>
      <td><span class="badge <?=match($state){'Expired'=>'Cancelled','Expiring'=>'pending',default=>'Completed'}?>"><?=$state?></span></td>
      <td><button class="link" data-open="issue<?=$l['id']?>">Remove units</button></td></tr>
  <?php endforeach; else: foreach ($stock as $s):
    $state=!$s['available']?'Empty':($s['available']<=$s['reorder_level']?'Low':'Available'); ?>
    <tr data-category="<?=h($s['category'])?>" data-state="<?=$state?>">
      <td><b><?=h($s['name'])?></b><small><?=h($s['sku'])?></small></td><td><?=h($s['category'])?></td>
      <td><?=$s['available']?> <?=h($s['unit'])?></td><td><?=$s['reorder_level']?></td><td><?=$s['price']?money($s['price']):'Internal'?></td>
      <td><span class="badge <?=match($state){'Empty'=>'Cancelled','Low'=>'pending',default=>'Completed'}?>"><?=$state?></span></td>
      <td><button class="link" data-open="receive<?=$s['id']?>">Receive</button></td></tr>
  <?php endforeach; endif ?>
  </tbody></table></div>
  <p class="no-results" hidden>No matching inventory records.</p>
  <?php if (!$stock && $access->can('clinic')): ?>
    <form class="matrix-note" method="post" data-confirm="Add fictional inventory for evaluation only?">
      <?php action('samples') ?><button>Add 16 sample products</button> Fictional balances for an empty demo inventory.
    </form>
  <?php endif ?>
</section>
<dialog id="item"><h2>New inventory item</h2>
  <form method="post" class="stack"><?php action('item') ?>
    <label>Product name<input name="name" required maxlength="100"></label>
    <div class="pair"><label>SKU<input name="sku" required maxlength="40"></label><label>Category<input name="category" required maxlength="50"></label></div>
    <div class="pair"><label>Unit<input name="unit" placeholder="Box, pack, piece" required maxlength="30"></label>
    <label>Reorder level<input type="number" name="minimum" required value="5" min="0"></label></div>
    <label>Retail price (AFN)<input name="price" type="number" value="0" required min="0"></label>
    <small>Set zero for internal supplies. Receive a batch before selling.</small><button>Create item</button>
  </form>
</dialog>
<?php $receiving=$view!=='lots'; foreach ($receiving?$stock:$lots as $row): $op=$receiving?'receive':'issue'; ?>
<dialog id="<?=$op.$row['id']?>"><h2><?=$receiving?'Receive':'Remove'?> · <?=h($row['name'])?></h2>
  <form method="post" class="stack"><?php action($op,$row['id']) ?>
    <?php if ($receiving): ?>
      <div class="pair"><label>Batch code<input name="batch" required maxlength="50"></label><label>Expiry (optional)<input type="date" name="expires"></label></div>
      <label>Unit cost (AFN)<input name="cost" type="number" min="0" required></label>
      <small>Record any supplier payment separately in Expenses.</small>
    <?php else: ?><p>Batch <?=h($row['batch'])?> · <?=$row['quantity']?> left</p><?php endif ?>
    <label>Quantity (<?=h($row['unit'])?>)<input name="quantity" type="number" min="1" max="<?=$row['quantity']??999999?>" required></label>
    <label><?=$receiving?'Supplier or reference':'Reason for removal'?><input name="reason" required maxlength="150"></label>
    <button><?=$receiving?'Receive batch':'Record removal'?></button>
  </form>
</dialog>
<?php endforeach ?>
