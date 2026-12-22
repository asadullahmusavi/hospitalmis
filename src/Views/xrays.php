<section class="panel imaging">
  <div class="panel-head">
    <h2><?=icon('xrays')?> X-ray library</h2>
    <div class="actions">
      <?php if ($images): ?>
        <input id="scan-search" type="search" aria-label="Search X-rays" placeholder="Type, date, tooth or notes">
      <?php endif ?>
      <label class="archived"><input type="checkbox" id="show-archived"> Include archived</label>
      <button data-open="upload"><?=icon('upload')?> Add X-ray</button>
    </div>
  </div>
  <div class="image-grid">
    <?php foreach ($images as $scan):
      $url = '?p=patients&id='.$pid.'&image='.$scan['id'];
    ?>
      <article class="scan" <?=$scan['archived_at']?'data-archived hidden':''?>>
        <button class="scan-preview" data-view-scan="<?=h($url)?>" aria-label="View X-ray #<?=$scan['id']?>">
          <img src="<?=h($url)?>" alt="<?=h($scan['image_type'])?>" loading="lazy">
          <span><?=icon('expand')?></span>
        </button>
        <div class="scan-body">
          <div class="row"><b><?=h($scan['image_type'])?></b><small><?=h($scan['captured_on'])?></small></div>
          <small>#<?=$scan['id']?> · <?=h($scan['teeth']?'FDI '.$scan['teeth']:'General')?> · <?=round($scan['byte_count']/1024)?> KB</small>
          <p dir="auto"><?=nl2br(h($scan['notes']))?></p>
          <div class="row">
            <a href="<?=h($url)?>&amp;download=1"><?=icon('download')?> Original</a>
            <form method="post">
              <?php action($scan['archived_at']?'restore':'archive',$scan['id']) ?>
              <button class="link"><?=$scan['archived_at']?'Restore':'Archive'?></button>
            </form>
          </div>
        </div>
      </article>
    <?php endforeach ?>
  </div>
  <div class="blank-state" id="empty-scans" <?=array_filter($images,static fn($s)=>!$s['archived_at'])?'hidden':''?>>
    <?=icon('xrays')?><h3>No active X-rays</h3><p>Upload an image or include archived records.</p>
  </div>
</section>
<dialog id="upload">
  <h2><?=icon('xrays')?> Add X-ray</h2>
  <p><?=h($person['name'])?> · #<?=$pid?></p>
  <form method="post" enctype="multipart/form-data" class="stack">
    <?php action('upload') ?>
    <label class="file-zone">Select an image
      <input type="file" name="image" accept="image/jpeg,image/png" required>
      <small>JPEG or PNG · up to 10 MB and 40 megapixels</small>
      <img hidden alt="Preview of selected X-ray">
    </label>
    <div class="pair">
      <label>Image type<select name="type" required>
        <option value="">Choose type</option>
        <?php foreach (PatientImages::TYPES as $type): ?><option><?=h($type)?></option><?php endforeach ?>
      </select></label>
      <label>Capture date<input type="date" name="captured" required max="<?=$today?>" value="<?=$today?>"></label>
    </div>
    <label>Teeth (optional)<input name="tooth" maxlength="210" placeholder="FDI numbers, e.g. 16, 21"></label>
    <?php if ($person['teeth']): ?>
      <button class="link" type="button" data-copy-teeth="<?=h(implode(', ', $person['teeth']))?>">Use marked teeth</button>
    <?php endif ?>
    <label>Notes<textarea name="notes" rows="3" maxlength="1000" dir="auto"></textarea></label>
    <button>Save X-ray</button>
  </form>
</dialog>
<dialog id="viewer">
  <h2><?=h($person['name'])?> · <span></span></h2>
  <div class="viewer-stage"><img alt="Selected patient X-ray" draggable="false"></div>
  <div class="actions">
    <button data-image-tool="out" aria-label="Zoom out"><?=icon('minus')?></button>
    <button data-image-tool="in" aria-label="Zoom in"><?=icon('plus')?></button>
    <button data-image-tool="rotate">Rotate</button>
    <label>Contrast <input type="range" min="50" max="200" value="100"></label>
    <button data-image-tool="reset">Reset</button>
    <a>Download original</a>
  </div>
</dialog>
