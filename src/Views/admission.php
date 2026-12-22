<?php
$values = $task === 'patient' ? $_POST : ($person ?? []);
$selected = is_array($values['teeth'] ?? null) ? array_filter($values['teeth'], 'is_string') : [];
?>
<form id="admission" method="post" class="admission <?=!$access->can('care')?'demographic':''?>">
  <?php action('patient', $pid) ?>
  <section class="panel details">
    <div class="panel-head"><h2><?=icon('user')?> Patient information</h2></div>
    <div class="stack">
      <label>Full name <em>*</em>
        <input required name="name" autocomplete="off" dir="auto" maxlength="100" placeholder="Patient’s full name" value="<?=h($values['name']??'')?>">
      </label>
      <label>Mobile number <em>*</em>
        <input required name="phone" type="tel" maxlength="30" placeholder="07X XXX XXXX" value="<?=h($values['phone']??'')?>">
      </label>
      <div class="pair">
        <label>Date of birth <em>*</em>
          <input required name="dob" type="date" min="1900-01-01" max="<?=$today?>" value="<?=h($values['dob']??'')?>">
        </label>
        <label>City / district <em>*</em>
          <input required name="city" maxlength="80" dir="auto" placeholder="e.g. Kabul" value="<?=h($values['city']??'')?>">
        </label>
      </div>
    </div>
    <?php if ($access->can('care')): ?>
    <div class="panel-head"><h2><?=icon('note')?> Clinical details</h2></div>
    <div class="stack">
      <label>Reason for visit
        <textarea name="concern" maxlength="500" dir="auto" placeholder="Describe the patient’s concern…" rows="3"><?=h($values['concern']??'')?></textarea>
      </label>
      <label>Allergies
        <input name="allergies" maxlength="250" dir="auto" placeholder="List any known allergies" value="<?=h($values['allergies']??'')?>">
      </label>
    </div>
    <?php endif ?>
  </section>
  <?php if ($access->can('care')) require __DIR__.'/partials/chart.php' ?>
  <button class="mobile-save"><?=icon('check')?> <?=$pid?'Save changes':'Save patient'?></button>
</form>
