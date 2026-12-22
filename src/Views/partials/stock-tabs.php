<div class="casebar"><div class="case-nav">
<?php $tabs=$page==='inventory'?['items'=>'Products','lots'=>'Batches & expiry','history'=>'Movements']:['items'=>'Checkout','history'=>'Receipts','returns'=>'Returns'];
foreach ($tabs as $key=>$caption): ?>
  <a href="?p=<?=$page?>&amp;view=<?=$key?>" <?=$key===$view?'aria-current="page"':''?>><?=$caption?></a>
<?php endforeach ?>
</div></div>
<?php if ($view==='history'||$view==='returns') require __DIR__.'/period.php' ?>
