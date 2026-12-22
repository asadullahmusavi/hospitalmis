<?php
require __DIR__.'/partials/stock-tabs.php';
if ($view==='returns'): require __DIR__.'/partials/returns.php';
elseif ($view==='history'):
    $receipts=[];
    foreach ($moves as $line) $receipts[$line['sale_id']][]=$line;
?>
<section class="panel records">
  <div class="panel-head"><h2>Gross receipts · <span data-visible-total aria-live="polite"><?=money(array_sum(array_map(fn($lines)=>$lines[0]['amount'],$receipts)))?></span></h2>
    <input data-filter type="search" placeholder="Receipt, product or cashier" aria-label="Search receipts"></div>
  <div class="filters"><?php foreach (['',...Expenses::METHODS] as $method): ?><button data-stage="<?=$method?>"><?=$method?:'All methods'?></button><?php endforeach ?></div>
  <div class="scroll"><table><thead><tr><th>Receipt</th><th>Products</th><th>Method</th><th>Cashier</th><th>Total</th><th>Action</th></tr></thead>
  <tbody><?php foreach ($receipts as $number=>$lines): $sale=$lines[0]; ?>
    <tr data-amount="<?=$sale['amount']?>" data-state="<?=h($sale['method'])?>"><td>#<?=$number?><small><?=$sale['moved_at']?></small></td>
    <td class="wrap-cell"><?=h(implode(', ',array_unique(array_column($lines,'name'))))?></td>
    <td><?=h($sale['method'])?></td><td><?=h($sale['username'])?></td><td><?=money($sale['amount'])?></td>
    <td><button class="link" data-open="receipt<?=$number?>">View & print</button></td></tr>
  <?php endforeach ?></tbody></table></div>
  <p class="no-results" hidden>No matching receipts.</p>
</section>
<?php foreach ($receipts as $number=>$lines): $sale=$lines[0]; ?>
<dialog class="paper" id="receipt<?=$number?>">
  <?=brand()?><h2>Receipt #<?=$number?></h2>
  <p><?=$sale['moved_at']?> · <?=h($sale['username'])?></p>
  <?php foreach ($lines as $line): ?>
    <div class="line"><span><?=h($line['name'])?><small><?=h($line['batch'])?> · <?=abs($line['delta'])?> × <?=money($line['price'])?></small></span>
      <b><?=money(-$line['delta']*$line['price'])?></b></div>
  <?php endforeach ?>
  <div class="line"><b>Paid · <?=h($sale['method'])?></b><b><?=money($sale['amount'])?></b></div>
  <?php foreach ($lines as $line): $remaining=-$line['delta']-$line['returned']; ?>
    <?php if ($line['returned']): ?><small><?=h($line['batch'])?> · <?=$line['returned']?> returned · <?=money($line['returned']*$line['price'])?></small><?php endif ?>
    <?php if ($remaining && $access->can('refunds')): ?>
    <details class="refund-form">
      <summary>Return <?=h($line['name'])?> · <?=h($line['batch'])?></summary>
      <form class="stack" method="post" data-confirm="Confirm you refunded this amount using the original payment method.">
        <?php action('refund',$line['id']) ?><input type="hidden" name="key" value="<?=bin2hex(random_bytes(16))?>">
        <div class="pair"><label>Units (max <?=$remaining?>)<input data-refund-price="<?=$line['price']?>" type="number" min="1" max="<?=$remaining?>" name="quantity" value="1" required></label>
          <label>Stock<select name="disposition"><option>Discard</option><option>Restock</option></select></label></div>
        <label>Reason<input required maxlength="150" name="reason"></label>
        <small>Restock only unopened, eligible items. Refund via <?=h($sale['method'])?>.</small>
        <button>Record refund · <output><?=money($line['price'])?></output></button>
      </form>
    </details>
    <?php endif; endforeach ?>
  <button class="print"><?=icon('print')?> Print receipt</button>
</dialog>
<?php endforeach; else:
$products=array_filter($stock,fn($s)=>$s['price']>0); ?>
<form class="checkout" method="post" id="checkout" data-confirm="Confirm payment received and deduct stock?">
  <?php action('sale') ?><input type="hidden" name="receipt_key" value="<?=bin2hex(random_bytes(16))?>">
  <section class="panel catalog">
    <div class="panel-head"><h2><?=icon('inventory')?> Retail products</h2>
      <input type="search" placeholder="Search product or SKU" aria-label="Find product" id="find-product"></div>
    <div class="filters">
      <label class="available"><input type="checkbox" id="in-stock"> In stock only</label>
      <select id="product-group" aria-label="Product category"><option value="">All categories</option>
        <?php foreach (array_unique(array_column($products,'category')) as $cat): ?><option><?=h($cat)?></option><?php endforeach ?>
      </select>
    </div>
    <div class="products">
      <?php foreach ($products as $k=>$s): ?>
        <button type="button" class="product-tile" data-item="<?=$s['id']?>" data-group="<?=h($s['category'])?>" data-price="<?=$s['price']?>" data-limit="<?=$s['available']?>" <?=$s['available']?'':'disabled'?>>
          <span class="row"><span class="role-icon color-<?=$k%4?>"><?=icon('inventory')?></span><small><?=h($s['sku'])?></small></span>
          <strong><?=h($s['name'])?></strong><span data-cart-count></span><small class="<?=$s['available']<=$s['reorder_level']?'low-units':''?>"><?=$s['available']?> in stock · <?=h($s['unit'])?></small>
          <span class="row"><b><?=money($s['price'])?></b><?=icon('plus')?></span>
        </button>
      <?php endforeach ?>
    </div>
    <p class="no-results" id="no-products" hidden>No matching products. Only items with a retail price appear here.</p>
  </section>
  <section class="panel basket">
    <div class="panel-head"><h2><?=icon('pos')?> Current sale</h2><button type="button" class="link" id="clear-cart">Clear</button></div>
    <div class="stack"><div id="cart-lines"></div>
      <div class="row"><b>Total</b><strong id="order-total" aria-live="polite">0 AFN</strong></div>
      <input type="hidden" name="expected">
      <label>Payment method<select name="method"><?php foreach (Expenses::METHODS as $method): ?><option><?=$method?></option><?php endforeach ?></select></label>
      <button id="sell" disabled>Record payment</button>
    </div>
  </section>
</form>
<?php endif ?>
