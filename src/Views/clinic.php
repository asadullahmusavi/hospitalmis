<div class="columns">
  <?php foreach (['dentist'=>['Dentists',$dentists,'specialty'],'service'=>['Services',$services,'price']] as $key=>[$label,$rows,$field]): ?>
    <section class="panel">
      <div class="panel-head"><h2><?=icon($key==='dentist'?'patients':'tooth')?><?=$label?></h2>
        <button class="secondary" data-open="<?=$key?>"><?=icon('plus')?> Add <?=$key?></button>
      </div>
      <?php foreach ($rows as $r): ?>
        <div class="line"><b><?=h($r['name'])?></b><?=h($field==='price'?money($r[$field]):$r[$field])?></div>
      <?php endforeach ?>
      <?php if (!$rows): ?><p class="no-results">Add your first <?=$key?>.</p><?php endif ?>
      <dialog id="<?=$key?>">
        <form method="post" class="stack">
          <?php action($key)?>
          <h2>Add <?=$key?></h2>
          <label>Name<input name="name" maxlength="100" required></label>
          <label><?=$field==='price'?'Price (AFN)':'Specialty'?>
            <input name="<?=$field?>" <?=$field==='price'?'type="number" min="0" max="99999999"':'maxlength="80"'?> required>
          </label>
          <button>Save <?=$key?></button>
        </form>
      </dialog>
    </section>
  <?php endforeach ?>
</div>
