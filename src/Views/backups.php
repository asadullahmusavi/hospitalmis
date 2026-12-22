<?php
$latest=reset($files);
if (!extension_loaded('sodium')): ?><div class="error">Enable sodium in XAMPP PHP and restart before creating or restoring a backup.</div><?php endif ?>
<div class="backup-summary panel">
  <span class="vault"><?=icon('backups')?></span>
  <div><small>Last local backup</small><h2><?=$latest?date('j M Y · H:i',$latest['date']):'No backup yet'?></h2></div>
  <div><small>Saved files</small><h2><?=count($files)?></h2></div>
  <div><small>Storage used</small><h2><?=number_format(array_sum(array_column($files,'size'))/1048576,2)?> MB</h2></div>
  <span class="seal"><?=icon('lock')?> Passphrase protected</span>
</div>
<section class="panel records">
  <div class="panel-head"><h2>Local backups</h2><input type="search" data-filter placeholder="Find backup" aria-label="Find backup"></div>
  <div class="scroll"><table><thead><tr><th>Created</th><th>Filename</th><th>Type</th><th>Size</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($files as $file=>$meta): ?>
      <tr><td><?=date('j M Y · H:i',$meta['date'])?></td><td><?=h($file)?></td>
        <td><?=str_starts_with($file,'safety-')?'Before restore':'Manual'?></td><td><?=number_format($meta['size']/1024)?> KB</td>
        <td><div class="actions"><a href="?p=backups&amp;backup=<?=rawurlencode($file)?>"><?=icon('download')?> Download</a>
        <button class="link" data-open="recover" data-file="<?=h($file)?>">Restore</button></div></td></tr>
    <?php endforeach ?>
  </tbody></table></div>
  <p class="no-results" hidden><?=$files?'No matching files.':'Create your first encrypted backup to protect clinic records.'?></p>
</section>
<section class="panel backup-help">
  <h2><?=icon('roles')?> Recovery checklist</h2>
  <ol>
    <li>Download a copy to a separate drive. Store the backup passphrase separately. A lost passphrase cannot be recovered.</li>
    <li>Use a trusted Denta MIS backup from this version. The XAMPP launcher keeps local files in <code>%LOCALAPPDATA%\DentaMIS\backups</code>.</li>
    <li>Ask staff to sign out. Restore replaces every clinic record and account. Sign in afterward with the administrator credentials from the backup.</li>
  </ol>
</section>
<dialog id="backup">
  <h2><?=icon('lock')?> Create encrypted backup</h2>
  <p>Includes patients, X-rays, finances, attendance, accounts and permissions.</p>
  <form method="post" class="stack" data-progress="Creating backup…"><?php action('backup') ?>
    <label>Backup passphrase<input type="password" required minlength="12" name="passphrase" autocomplete="new-password"></label>
    <label>Repeat passphrase<input type="password" required minlength="12" name="repeat" autocomplete="new-password"></label>
    <small>Use at least 12 characters. You will need this passphrase to restore the file.</small>
    <button>Create encrypted backup</button>
  </form>
</dialog>
<dialog id="recover">
  <h2><?=icon('history')?> Restore database</h2>
  <p>All clinic records and accounts will be replaced. The current database will first be saved as a safety copy using the supplied backup passphrase.</p>
  <form method="post" enctype="multipart/form-data" class="stack" data-progress="Checking and restoring…">
    <?php action('recover') ?>
    <label>Backup source<select name="file"><option value="">Upload a .denta file</option>
      <?php foreach (array_keys($files) as $file): ?><option><?=h($file)?></option><?php endforeach ?>
    </select></label>
    <label>Backup file · up to 128 MB<input type="file" name="archive" accept=".denta"></label>
    <label>Backup passphrase<input type="password" name="passphrase" autocomplete="off" required></label>
    <label>Current administrator password<input type="password" name="current_password" autocomplete="current-password" required></label>
    <label>Type RESTORE to confirm<input name="confirmation" pattern="RESTORE" required autocomplete="off"></label>
    <button class="destructive">Replace database</button>
  </form>
</dialog>
