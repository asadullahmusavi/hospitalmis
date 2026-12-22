<?php
$models=[
    'implant'=>['Dental implant','Components separated','Assembled','Crown','Abutment','Threaded fixture'],
    'extraction'=>['Tooth extraction','Seated','Removed','Molar','Roots','Socket'],
    'braces'=>['Orthodontics','Offset teeth','Aligned teeth','Enamel','Brackets','Archwire'],
    'jaw'=>['Maxillofacial surgery','Initial position','Repositioned','Upper jaw (maxilla)','Lower jaw (mandible)','Fixation plates']
];
$mode=isset($models[$_GET['model']??''])?$_GET['model']:'implant';
$labels=$models[$mode];
?>
<div class="casebar"><div class="case-nav">
  <?php foreach ($models as $key=>$item): ?>
    <a href="?p=studio&amp;model=<?=$key?>" <?=$key===$mode?'aria-current="page"':''?>><?=$item[0]?></a>
  <?php endforeach ?>
</div></div>
<section class="studio panel" data-model="<?=$mode?>">
  <div class="viewport">
    <div class="model-tag">3D · <?=$labels[0]?></div>
    <canvas tabindex="0" aria-label="Interactive <?=$labels[0]?> illustration. Drag or use arrow keys to rotate."></canvas>
    <div class="viewer-tools">
      <button data-angle="0">Front</button><button data-angle="1.45">Side</button>
      <button data-angle="top">Top</button><button data-angle="reset">Reset</button>
    </div>
  </div>
  <div class="studio-controls stack">
    <div><small>Procedure illustration</small><h2><?=$labels[0]?></h2></div>
    <div class="parts"><small>Highlight a component</small>
      <?php foreach (array_slice($labels,3) as $n=>$label): ?><button data-part="<?=$n+1?>" aria-pressed="false"><span>0<?=$n+1?></span><?=h($label)?></button><?php endforeach ?>
    </div>
    <div><label>Model position<input type="range" min="0" max="100" value="<?=$mode==='implant'?10:55?>" id="position"></label>
      <div class="row"><small><?=$labels[1]?></small><small><?=$labels[2]?></small></div></div>
    <div class="pair"><button id="play-model">Play motion</button><button id="turn-model" class="secondary">Rotate</button></div>
    <label>Zoom<input type="range" min="60" max="175" value="100" id="magnify"></label>
    <small>Drag or use the arrow keys to rotate. These are simplified illustrations for discussion. They contain no patient scans, measurements or surgical instructions.</small>
  </div>
</section>
