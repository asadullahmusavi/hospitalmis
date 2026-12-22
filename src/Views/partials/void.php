<dialog id="<?=$voidTask.$voidId?>">
  <h2>Void <?=$subject?> #<?=$voidId?></h2>
  <p>The original entry and your reason will remain in the history. This cannot be undone.</p>
  <form method="post" class="stack">
    <?php action($voidTask,$voidId) ?>
    <label>Reason<textarea name="reason" maxlength="250" required rows="3"></textarea></label>
    <button class="destructive">Confirm void</button>
  </form>
</dialog>
