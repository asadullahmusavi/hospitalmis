<dialog id="visit<?=$id?>">
  <h2><?=h($v['patient'])?></h2>
  <p><?=h($v['service'])?> · <?=date('j M Y · H:i',strtotime($v['starts_at']))?></p>
  <div class="intake-note">
    <b>Allergies</b> · <?=h($v['allergies'] ?: 'Unknown')?><br>
    <?php if ($v['concern']): ?><b>Reason</b> · <?=h($v['concern'])?><br><?php endif ?>
    <b>Marked for review</b> · <?=h($v['intake'] ?: 'None')?>
  </div>
  <?php if ($v['starts_at']<=date('Y-m-d H:i:s')): ?>
    <form method="post" class="stack">
      <?php action('complete',$id)?>
      <div>
        <label>Treated teeth (FDI, optional)
          <input name="tooth" maxlength="210" placeholder="e.g. 16, 21, 46">
        </label>
        <?php if ($v['intake']): ?>
          <button class="link copy" type="button" data-copy-teeth="<?=h($v['intake'])?>">Use marked teeth</button>
        <?php endif ?>
      </div>
      <label>Treatment notes<textarea name="notes" required maxlength="5000" rows="3"></textarea></label>
      <label>Final fee (AFN)<input required name="fee" type="number" min="0" max="99999999" value="<?=$v['price']?>"></label>
      <button>Complete visit & create invoice</button>
    </form>
  <?php else: ?><p>Record treatment once the appointment starts.</p><?php endif ?>
  <form method="post" data-confirm="Cancel this appointment and release its time slot?">
    <?php action('cancel',$id)?><button class="link danger">Cancel appointment</button>
  </form>
</dialog>
