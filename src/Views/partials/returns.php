<section class="panel records">
  <div class="panel-head"><h2>Refunds · <span data-visible-total></span></h2>
    <input type="search" data-filter placeholder="Product, receipt or reason" aria-label="Search refunds"></div>
  <div class="filters"><?php foreach (['','Discarded','Restocked'] as $state): ?>
    <button data-stage="<?=$state?>"><?=$state?:'All'?></button><?php endforeach ?></div>
  <div class="scroll"><table><thead><tr><th>Return</th><th>Receipt</th><th>Product</th><th>Reason</th><th>Stock</th><th>Refund</th><th>By</th></tr></thead>
    <tbody><?php foreach ($returns as $r): $state=$r['restocked']?'Restocked':'Discarded'; ?>
      <tr data-state="<?=$state?>" data-amount="<?=$r['units']*$r['price']?>">
        <td>#<?=$r['id']?><small><?=$r['refunded_at']?></small></td><td>#<?=$r['sale_id']?></td>
        <td><?=h($r['name'])?><small><?=h($r['batch'])?> · <?=$r['units']?> units</small></td>
        <td class="wrap-cell"><?=h($r['reason'])?></td><td><span class="badge <?=$r['restocked']?'Completed':'pending'?>"><?=$state?></span></td>
        <td><?=money($r['units']*$r['price'])?><small><?=h($r['method'])?></small></td><td><?=h($r['username'])?></td>
      </tr>
    <?php endforeach ?></tbody>
  </table></div>
  <p class="no-results" hidden>No matching returns.</p>
</section>
