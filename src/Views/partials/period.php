<?php
$presets = [
    'Today' => $today,
    'Last 7 days' => date('Y-m-d', strtotime('-6 days')),
    'This month' => date('Y-m-01'),
    'This year' => date('Y-01-01')
];
?>
<form class="period panel" method="get">
  <input type="hidden" name="p" value="<?=$page?>">
  <div class="quick-ranges">
    <?php foreach ($presets as $label=>$start): ?>
      <a href="?p=<?=$page?>&amp;start=<?=$start?>&amp;end=<?=$today?>"
        <?=$period->start===$start && $period->end===$today?'aria-current="date"':''?>><?=$label?></a>
    <?php endforeach ?>
  </div>
  <div class="dates">
    <input type="date" aria-label="From date" name="start" value="<?=$period->start?>" required>
    <span>to</span>
    <input type="date" aria-label="To date" name="end" value="<?=$period->end?>" required>
    <button class="secondary">Apply</button>
  </div>
</form>
