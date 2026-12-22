<div class="metrics">
  <?php foreach ($metrics as $index => [$symbol,$label,$value]): ?>
    <div class="panel">
      <span class="color-<?=$index?>"><?=icon($symbol)?></span>
      <div><small><?=$label?></small><strong><?=$value?></strong></div>
    </div>
  <?php endforeach ?>
</div>
