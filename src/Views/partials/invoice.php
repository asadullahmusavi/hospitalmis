<dialog id="bill<?=$bill?>">
  <?=brand()?>
  <h2><?=$access->can('billing')?'Invoice':'Treatment'?> #<?=$bill?></h2>
  <p>Patient #<?=$v['patient_id']?> · <?=h($v['patient'])?> · <?=h($v['service'])?></p>
  <small><?=date('j M Y · H:i',strtotime($v['starts_at']))?> · <?=h($v['dentist'])?></small>
  <?php if ($access->can('care')): ?>
  <?php if ($v['tooth']): ?><p>Treated teeth · <?=h($v['tooth'])?></p><?php endif ?>
  <p><?=nl2br(h($v['notes']))?></p>
  <?php endif ?>
  <?php if ($access->can('billing')): ?>
  <div class="line">Fee <b><?=money($v['fee'])?></b></div>
  <div class="line">Paid <b><?=money($v['paid'])?></b></div>
  <div class="line">Outstanding <b><?=money($due)?></b></div>
  <?php foreach ($payments[$bill]??[] as $payment): ?>
    <p>#<?=$payment['id']?> · <?=$payment['paid_at']?> · <?=$payment['method']?> · <?=money($payment['amount'])?></p>
  <?php endforeach ?>
  <?php if ($due): ?>
    <form class="stack" method="post" data-confirm="Record this payment?">
      <?php action('pay',$bill)?>
      <label>Payment (AFN)<input type="number" min="1" max="<?=$due?>" value="<?=$due?>" required name="amount"></label>
      <label>Method<select name="method"><option>Cash</option><option>Card</option><option>Transfer</option></select></label>
      <button>Record payment</button>
    </form>
  <?php endif ?>
  <button class="link print" type="button">Print invoice</button>
  <?php endif ?>
</dialog>
