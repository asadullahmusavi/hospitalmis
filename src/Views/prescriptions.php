<section class="panel records">
  <div class="panel-head">
    <h2><?=icon('rx')?> Prescription history</h2>
    <button data-open="prescribe"><?=icon('plus')?> New prescription</button>
  </div>
  <?php if (!$prescriptions): ?>
    <div class="blank-state"><?=icon('rx')?><h3>No prescriptions yet</h3>
      <p>Record the dentist’s instructions here to keep a printable copy in this chart.</p>
    </div>
  <?php else: ?>
    <div class="scroll">
      <table>
        <thead><tr><th>Issued</th><th>Dentist</th><th>Medication</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($prescriptions as $rxId=>$rx): ?>
          <tr>
            <td><?=h($rx['issued_on'])?><small>Rx #<?=$rxId?></small></td>
            <td><?=h($rx['dentist'])?></td>
            <td class="wrap-cell"><?=h(implode(', ', array_column($rx['lines'],'medication')))?></td>
            <td><span class="badge <?=$rx['voided_at']?'Cancelled':'Completed'?>"><?=$rx['voided_at']?'Void':'Recorded'?></span></td>
            <td><div class="actions">
              <button class="link" data-open="rx<?=$rxId?>"><?=$rx['voided_at']?'View':'View & print'?></button>
              <?php if (!$rx['voided_at'] && $access->assigned($rx['dentist_id'])): ?><button class="bare text-action" data-open="void-rx<?=$rxId?>">Void</button><?php endif ?>
            </div></td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </div>
  <?php endif ?>
</section>
<dialog id="prescribe" class="rx-editor">
  <h2><?=icon('rx')?> New prescription</h2>
  <p><?=h($person['name'])?> · #<?=$pid?> · Born <?=h($person['dob'])?></p>
  <div class="allergy">Allergies · <?=h($person['allergies']?:'Unknown')?></div>
  <?php if (!$dentists): ?>
    <p>Add a dentist in <a href="?p=clinic">Clinic setup</a> first.</p>
  <?php else: ?>
    <form method="post" class="stack">
      <?php action('prescribe') ?>
      <div class="pair">
        <label>Prescribing dentist<select required name="dentist">
          <option value="">Choose dentist</option>
          <?php foreach ($dentists as $d): if (!$access->assigned($d['id'])) continue; ?><option value="<?=$d['id']?>"><?=h($d['name'])?></option><?php endforeach ?>
        </select></label>
        <label>Issue date<input type="date" required name="issued" value="<?=$today?>" max="<?=$today?>"></label>
      </div>
      <div class="medications" data-limit="<?=Prescriptions::MAX_LINES?>">
        <?php
        $rows = $task==='prescribe' && is_array($_POST['meds']??null) ? array_values(array_slice($_POST['meds'],0,Prescriptions::MAX_LINES)) : [];
        foreach (($rows ?: [[]]) as $n=>$row):
        ?>
          <fieldset class="med">
            <legend>Medication <?=$n+1?></legend>
            <?php foreach (['medication'=>['Medicine & strength',150],'dose'=>['Dose',100],
                           'directions'=>['Route, frequency & directions',300],'duration'=>['Duration',100]] as $key=>[$label,$length]): ?>
              <label><?=$label?><input required dir="auto" maxlength="<?=$length?>" data-field="<?=$key?>"
                name="meds[<?=$n?>][<?=$key?>]" value="<?=h($row[$key]??'')?>"></label>
            <?php endforeach ?>
            <button type="button" class="bare" data-remove-med title="Remove medication" aria-label="Remove medication"><?=icon('close')?></button>
          </fieldset>
        <?php endforeach ?>
      </div>
      <button type="button" class="link" data-add-med><?=icon('plus')?> Add medication</button>
      <label>Additional instructions<textarea dir="auto" rows="2" name="notes" maxlength="1000"></textarea></label>
      <button>Save prescription</button>
    </form>
  <?php endif ?>
</dialog>
<?php foreach ($prescriptions as $rxId=>$rx): ?>
  <dialog id="rx<?=$rxId?>" class="rx-sheet">
    <div class="row"><?=brand()?><b>Prescription #<?=$rxId?></b></div>
    <div class="rx-ident"><h2><?=h($rx['patient_name'])?> · #<?=$pid?></h2>
      <p>Born <?=h($rx['birth_date'])?></p>
      <p><?=h($rx['dentist'])?> · <?=h($rx['issued_on'])?></p>
    </div>
    <?php if ($rx['voided_at']): ?><div class="error">VOID · <?=h($rx['voided_at'])?> · <?=h($rx['void_reason'])?></div><?php endif ?>
    <?php foreach ($rx['lines'] as $line): ?>
      <div class="rx-line">
        <b><?=$line['line_no']?>. <?=h($line['medication'])?></b>
        <p>Dose · <?=h($line['dose'])?> &nbsp; Duration · <?=h($line['duration'])?></p>
        <div dir="auto"><?=h($line['directions'])?></div>
      </div>
    <?php endforeach ?>
    <?php if ($rx['notes']): ?><p dir="auto"><?=nl2br(h($rx['notes']))?></p><?php endif ?>
    <?php if (!$rx['voided_at']): ?>
      <div class="signature">Dentist signature</div>
      <button class="print"><?=icon('print')?> Print prescription</button>
    <?php endif ?>
  </dialog>
  <?php if (!$rx['voided_at'] && $access->assigned($rx['dentist_id'])):
    $voidTask='void-rx'; $voidId=$rxId; $subject='prescription'; require __DIR__.'/partials/void.php';
  endif ?>
<?php endforeach ?>
