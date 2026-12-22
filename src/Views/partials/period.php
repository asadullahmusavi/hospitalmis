<?php
$history=in_array($page,['inventory','pos'],true)?'&amp;view='.$view:'';
$presets = [
    'Today' => $today,
    'Last 7 days' => date('Y-m-d', strtotime('-6 days')),
    'Last 30 days'=>date('Y-m-d',strtotime('-29 days')),
    'This month' => date('Y-m-01'),
    'This year' => date('Y-01-01')
];
?>
<?php if ($page!=='reports'): ?><p class="printed-period"><?=$period->start?> – <?=$period->end?> · Kabul time</p><?php endif ?>
<form class="period panel" method="get">
  <input type="hidden" name="p" value="<?=$page?>">
  <?php if ($history): ?><input type="hidden" name="view" value="<?=$view?>"><?php endif ?>
  <div class="quick-ranges">
    <?php foreach ($presets as $label=>$start): ?>
      <a href="?p=<?=$page?><?=$history?>&amp;start=<?=$start?>&amp;end=<?=$today?>"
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
