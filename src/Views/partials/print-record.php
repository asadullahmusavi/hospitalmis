<?php
$historyPrint=$page==='patients' && $tab==='history';
$printTitle=$page==='studio'?'Procedure illustration':($historyPrint?'Clinical history':'Treatment plan');
$printRows=$historyPrint?$timeline??[]:array_filter($timeline??[],fn($r)=>$r['status']!=='Withdrawn');
?>
<article id="clinical-sheet">
  <div class="paper-title"><?=brand()?><div><h1><?=$printTitle?></h1><small>Printed <?=date('d M Y · H:i')?> Kabul · <?=h($me['full_name'])?></small></div></div>
  <?php if ($person): ?>
    <div class="paper-id"><strong><?=h($person['name'])?></strong><span>Patient #<?=$pid?></span><span>Born <?=h($person['dob'])?></span></div>
  <?php endif ?>
  <?php if ($page==='studio'): ?>
    <h2 id="print-model-name"></h2><canvas id="print-model" aria-label="Current view of the illustrative model"></canvas>
    <p id="print-selection"></p><p>Educational model only. This image is independent of patient scans and measurements.</p>
  <?php else: ?>
    <p><b>Allergies</b> · <?=h($person['allergies']?:'Unknown')?></p>
    <p><b>Admission findings</b> ·
    <?php foreach ($person['teeth'] as $code): ?><?=h($code)?> <?=h($person['findings'][$code]??'Review')?> &nbsp;<?php endforeach ?>
    <?=$person['teeth']?'':'None recorded'?></p>
    <h2><?=$historyPrint?'Procedure record':'Proposed services and estimates'?></h2>
    <table><thead><tr><th>Ref / date</th><th>Procedure and notes</th><th>FDI</th><th>Due / status</th><th>AFN</th></tr></thead>
    <tbody><?php foreach ($printRows as $r): ?>
      <tr><td>#<?=$r['id']?><br><?=substr($r['created_at'],0,10)?><br><?=h($r['username'])?></td>
        <td><?=h($r['model']?StudioPlan::MODELS[$r['model']].' · ':'')?><?=h($r['service'])?><br><?=nl2br(h($r['notes']))?></td>
        <td><?=h($r['teeth']?:'General')?></td><td><?=$r['due_on']?><br><?=h($r['status'])?></td>
        <td><?=number_format($r['estimate'])?></td></tr>
    <?php endforeach ?></tbody></table>
    <?php if (!$printRows): ?><p>No procedures recorded.</p><?php endif ?>
    <?php if ($historyPrint): ?>
      <h2>Visits and treatment notes</h2>
      <?php foreach ($visits as $v): ?>
        <div class="paper-visit"><b><?=h($v['starts_at'])?> · <?=h($v['service'])?> · <?=h($v['dentist'])?></b>
          <p><?=h(VisitQueue::stage($v))?><?= $v['tooth']?' · Treated FDI '.h($v['tooth']):''?></p>
          <?=nl2br(h($v['notes']??''))?></div>
      <?php endforeach ?>
      <?php if (!$visits): ?><p>No visits recorded.</p><?php endif ?>
    <?php else: ?>
      <p><strong>Open estimate · <?=money(array_sum(array_column(array_filter($printRows,fn($r)=>in_array($r['status'],['Planned','Booked'],true)),'estimate')))?></strong></p>
      <p>Estimates apply to the complete selection for each service. Final fees are recorded at treatment.</p>
    <?php endif ?>
  <?php endif ?>
  <div class="paper-sign"><span>Clinician signature</span><span>Date</span></div>
  <small>Confidential · Denta MIS · Kabul, Afghanistan</small>
</article>
