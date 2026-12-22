<?php
$findings = is_array($values['findings'] ?? null)
    ? array_intersect(array_filter($values['findings'], 'is_string'), PatientRecords::FINDINGS)
    : [];
?>
<section class="panel dental" data-chart data-findings="<?=h(json_encode($findings))?>">
  <div class="panel-head">
    <h2><?=icon('tooth')?> Dental chart</h2>
    <div class="segmented" role="group" aria-label="Dentition">
      <button type="button" data-set="permanent" aria-pressed="true">Permanent</button>
      <button type="button" data-set="primary" aria-pressed="false">Primary</button>
    </div>
  </div>
  <div class="palette" role="group" aria-label="Finding to mark">
    <?php if ($page==='studio'): ?><small>Plan sites · FDI notation</small><?php endif ?>
    <?php foreach ($page==='studio'?[]:PatientRecords::FINDINGS as $finding): ?>
      <button type="button" data-finding="<?=$finding?>" aria-pressed="<?=$finding==='Review'?'true':'false'?>"><i></i><?=$finding?></button>
    <?php endforeach ?>
    <button type="button" class="bare undo" aria-label="Undo last change" title="Undo last change" disabled><?=icon('reset')?></button>
  </div>
  <div class="chart-area">
    <div class="chart-toolbar">
      <div class="segmented" role="group" aria-label="Chart view">
        <button type="button" data-mode="model" title="3D model" aria-label="3D model" aria-pressed="true"><?=icon('cube')?> 3D</button>
        <button type="button" data-mode="numbers" title="Number grid" aria-label="Number grid" aria-pressed="false"><?=icon('grid')?></button>
      </div>
      <button type="button" class="tool" data-tool="expand" title="Expand chart" aria-label="Expand chart"><?=icon('expand')?></button>
    </div>
    <div class="stage">
      <canvas aria-label="3D tooth selector. Use the numbered buttons to select teeth."></canvas>
      <svg class="guides" aria-hidden="true"></svg>
      <div class="markers"></div>
      <div class="orientation" aria-hidden="true">
        <span>Upper</span><div><b>R</b><i></i><b>L</b></div><span>Lower</span>
      </div>
      <button type="button" class="reset-labels secondary" hidden>Restore labels</button>
      <div class="tooltip" hidden></div>
    </div>
    <div class="numeric" hidden></div>
    <div class="zoom">
      <?php foreach (['plus'=>'Zoom in','minus'=>'Zoom out','reset'=>'Reset view'] as $tool=>$text): ?>
        <button type="button" class="tool" title="<?=$text?>" aria-label="<?=$text?>" data-tool="<?=$tool?>"><?=icon($tool)?></button>
      <?php endforeach ?>
    </div>
    <div class="chart-hint"><?=icon('rotate')?> Drag to rotate</div>
  </div>
  <div class="selection">
    <div class="row"><b>Selected teeth <span class="counter" aria-live="polite">0</span></b>
      <button type="button" class="link" data-tool="clear" disabled>Clear all</button>
    </div>
    <div class="chips">
      <?php foreach ($selected as $code): ?><input type="hidden" name="teeth[]" value="<?=h($code)?>"><?php endforeach ?>
      <?php foreach ($findings as $code=>$type): ?><input type="hidden" name="findings[<?=h($code)?>]" value="<?=h($type)?>"><?php endforeach ?>
    </div>
    <small class="empty"><?=$page==='studio'?'Select teeth on the model or number grid.':'Choose a finding, then select a tooth. Select it again to remove the mark.'?></small>
    <noscript>Enable JavaScript to interact with the dental chart.</noscript>
  </div>
</section>
