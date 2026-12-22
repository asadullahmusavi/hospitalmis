<section class="panel preferences">
  <div class="panel-head"><h2><?=icon('settings')?> Workspace appearance</h2><button id="reset-theme" class="secondary">Reset defaults</button></div>
  <div class="stack">
    <h3>Color theme</h3>
    <div class="swatches">
      <?php foreach (['lagoon'=>'Lagoon','ocean'=>'Ocean','iris'=>'Iris','forest'=>'Forest','graphite'=>'Graphite','berry'=>'Berry'] as $key=>$caption): ?>
        <button type="button" data-theme="<?=$key?>" data-palette="<?=$key?>" aria-pressed="false">
          <span class="mockup"><i></i><i></i><i></i></span>
          <span class="row"><?=$caption?> <?=icon('check')?></span>
        </button>
      <?php endforeach ?>
    </div>
    <div class="pair">
      <label>Table density<select id="density"><option value="standard">Standard</option><option value="compact">Compact</option><option value="roomy">Comfortable</option></select></label>
      <label>Text size<select id="text-size"><option value="standard">Standard</option><option value="large">Large</option></select></label>
    </div>
    <small>Preferences are saved in this browser. Printed documents keep a white background.</small>
  </div>
</section>
