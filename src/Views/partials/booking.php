<dialog id="book" aria-labelledby="booking-title">
  <h2 id="booking-title"><?=icon('schedule')?> Book appointment</h2>
  <?php if (!$patients || !$dentists || !$services): ?>
    <p>Register a <a href="?p=admission">patient</a> and add dentists and services in <a href="?p=clinic">Clinic setup</a> first.</p>
  <?php else: ?>
    <form class="stack" method="post">
      <?php action('book') ?>
      <input type="hidden" name="item" value="">
      <small class="plan-booking" hidden>Linked to the treatment plan</small>
      <label>Patient
        <select name="patient" required>
          <option value="">Choose patient</option>
          <?php foreach ($patients as $id=>$p): ?>
            <option value="<?=$id?>" <?=$pid===$id?'selected':''?>><?=h($p['name'])?> · #<?=$id?></option>
          <?php endforeach ?>
        </select>
      </label>
      <?php foreach (['dentist'=>$dentists,'service'=>$services] as $key=>$items): ?>
        <label><?=ucfirst($key)?>
          <select required name="<?=$key?>">
            <option value="">Choose <?=$key?></option>
            <?php foreach ($items as $item): ?>
              <option data-name="<?=h($item['name'])?>" value="<?=$item['id']?>"><?=h($item['name'])?> <?=isset($item['price'])?money($item['price']):''?></option>
            <?php endforeach ?>
          </select>
        </label>
      <?php endforeach ?>
      <div class="pair">
        <label>Date<input type="date" name="day" value="<?=$day?>" required></label>
        <label>Start time<input type="time" step="1800" name="time" value="09:00" required></label>
      </div>
      <div data-slots></div>
      <small>30-minute appointment · Kabul time</small>
      <button>Book appointment</button>
    </form>
  <?php endif ?>
</dialog>
