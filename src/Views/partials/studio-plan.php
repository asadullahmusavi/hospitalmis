<?php
$draft=$task==='studio-plan'?$_POST:[];
$source=null;
if (!$draft && isset($_GET['item'])) {
    foreach ($timeline as $entry) {
        if ($entry['model'] && (string)$entry['id']===$_GET['item']) {
            $source=$entry['id'];
            $draft=['model'=>$entry['model'],'service'=>$entry['service_id'],'estimate'=>$entry['estimate'],
                'teeth'=>explode(', ',$entry['teeth']),'notes'=>$entry['notes']];
            break;
        }
    }
}
$values=[];
$selected=$person['teeth'];
if ($draft) {
    try { $selected=ToothSelection::fromForm($draft['teeth']??[])->codes; }
    catch (DomainException) { $selected=[]; }
}
$mode=is_string($draft['model']??null) && isset($models[$draft['model']])?$draft['model']:$mode;
$labels=$models[$mode];
?>
<div class="case-info"><?=avatar($person['name'],$pid)?><b>Patient #<?=$pid?></b>
  <span>Born <?=h($person['dob'])?></span><span class="allergy">Allergies · <?=h($person['allergies']?:'Unknown')?></span>
</div>
<?php if ($source): ?><p>Reviewing procedure #<?=$source?>. Saving creates a new plan item and preserves the original.</p>
<?php elseif (isset($_GET['item']) && !$draft): ?><p>Procedure unavailable for this patient. Showing the admission chart.</p><?php endif ?>
<form id="procedure" class="procedure-layout" method="post">
  <?php action('studio-plan') ?>
  <input type="hidden" name="patient" value="<?=$pid?>">
  <input type="hidden" name="request_key" value="<?=bin2hex(random_bytes(16))?>">
  <?php require __DIR__.'/chart.php' ?>
  <section class="panel">
    <div class="panel-head"><h2><?=icon('studio')?> Assign procedure</h2></div>
    <div class="stack">
      <label>Procedure<select name="model" required>
        <?php foreach (StudioPlan::MODELS as $key=>$name): ?>
          <option value="<?=$key?>" <?=$mode===$key?'selected':''?>><?=h($name)?></option>
        <?php endforeach ?>
      </select></label>
      <a href="#illustration" class="view-model"><?=icon('cube')?> Explore procedure model <?=icon('arrow')?></a>
      <label>Clinic service for booking<select name="service" required>
        <option value="">Choose a booking service</option>
        <?php foreach ($services as $service): ?>
          <option data-price="<?=$service['price']?>" value="<?=$service['id']?>" <?=($draft['service']??'')==$service['id']?'selected':''?>><?=h($service['name'])?></option>
        <?php endforeach ?>
      </select></label>
      <div class="pair">
        <label>Total estimate (AFN)<input type="number" name="estimate" required min="0" max="99999999" value="<?=h($draft['estimate']??'')?>"></label>
        <label>Follow-up date<input type="date" required name="due" value="<?=h($draft['due']??$today)?>"></label>
      </div>
      <label>Plan notes<textarea rows="3" name="notes" maxlength="500" placeholder="Optional clinical notes"><?=h($draft['notes']??'')?></textarea></label>
      <div class="marked"><b>Admission findings</b><small>
        <?php foreach ($person['teeth'] as $code): ?><?=h($code)?> · <?=h($person['findings'][$code]??'Review')?> &nbsp;<?php endforeach ?>
        <?=$person['teeth']?'':'No findings recorded'?>
      </small></div>
      <small>One estimate covers all selected teeth. Admission findings stay unchanged. Save each additional procedure separately.</small>
      <button><?=icon('save')?> Save to treatment plan</button>
    </div>
  </section>
</form>
<div class="row model-heading" id="illustration"><h2>Procedure illustration</h2><a href="#procedure">Back to tooth selection</a></div>
