<dialog id="move<?=$id?>">
  <h2><?=icon('schedule')?> Reschedule appointment</h2>
  <p><?=h($v['patient'])?> · <?=h($v['service'])?></p>
  <form method="post" class="stack">
    <?php action('reschedule',$id)?>
    <label>Dentist
      <select name="dentist" required>
        <?php foreach ($dentists as $dentist): ?>
          <option value="<?=$dentist['id']?>" <?=$v['dentist_id']===$dentist['id']?'selected':''?>><?=h($dentist['name'])?></option>
        <?php endforeach ?>
      </select>
    </label>
    <div class="pair">
      <label>Date<input name="day" type="date" required value="<?=substr($v['starts_at'],0,10)?>"></label>
      <label>Start time<input name="time" type="time" step="1800" required value="<?=substr($v['starts_at'],11,5)?>"></label>
    </div>
    <input type="hidden" name="patient" value="<?=$v['patient_id']?>">
    <div data-slots></div>
    <button>Save new time</button>
  </form>
</dialog>
