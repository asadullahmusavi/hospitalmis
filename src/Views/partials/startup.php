<div class="startup" hidden aria-hidden="true">
  <?=brand()?>
  <div class="tooth-halo"><canvas></canvas></div>
  <div class="pulse-bars"><?php for ($i=0;$i<21;$i++): ?><i style="--n:<?=$i?>"></i><?php endfor ?></div>
  <p>Opening your workspace</p>
</div>
<div class="page-busy" hidden role="status"><span></span>Loading…</div>
