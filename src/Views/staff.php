<?php require __DIR__.'/partials/role-cards.php' ?>
<section class="panel records staff-list">
  <div class="panel-head">
    <h2>Employee directory <span class="counter"><?=count($team)?></span></h2>
    <input type="search" data-filter placeholder="Find name or username" aria-label="Search employees">
  </div>
  <div class="filters">
    <?php foreach ([''=>'All roles']+Access::ROLES as $role=>$label): ?>
      <button data-stage="<?=$role?>"><?=$label?></button>
    <?php endforeach ?>
    <select aria-label="Account status" data-category-filter><option value="">All statuses</option><option>Active</option><option>Disabled</option></select>
  </div>
  <div class="scroll">
    <table><thead><tr><th>Employee</th><th>Role</th><th>Account</th><th>Last sign-in</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($team as $member): $status=$member['active']?'Active':'Disabled'; $role=$member['role_code']; ?>
        <tr data-state="<?=$role?>" data-category="<?=$status?>">
          <td><div class="identity"><?=avatar($member['full_name'],$member['user_id'])?>
            <div><b><?=h($member['full_name'])?></b><small>@<?=h($member['username'])?></small></div></div></td>
          <td><span class="role-label <?=$role?>"><?=icon($role)?> <?=Access::ROLES[$role]?></span>
            <?php if ($member['dentist']): ?><small><?=h($member['dentist'])?></small><?php endif ?></td>
          <td><span class="badge <?=$member['active']?'Completed':'Cancelled'?>"><?=$status?></span></td>
          <td><?=$member['last_login']?date('j M Y · H:i',strtotime($member['last_login'])):'No sign-in yet'?></td>
          <td><?php if ($member['user_id']===$me['user_id']): ?><button class="link" data-open="password">My password</button>
          <?php else: ?><button class="link" data-open="staff-save<?=$member['user_id']?>"><?=icon('edit')?> Edit</button><?php endif ?></td>
        </tr>
      <?php endforeach ?>
    </tbody></table>
  </div>
  <p class="no-results" hidden>No matching employees.</p>
</section>
<details class="panel activity">
  <summary><?=icon('history')?> Recent administration activity</summary>
  <?php foreach ($activity as $event): ?>
    <div class="line"><span><b>@<?=h($event['actor'])?></b> · <?=h($event['summary'])?></span><small><?=h($event['occurred_at'])?></small></div>
  <?php endforeach ?>
  <?php if (!$activity): ?><p class="no-results">No changes yet.</p><?php endif ?>
</details>
<?php foreach ([[],...$team] as $member):
    $editId=$member['user_id']??0;
    if ($editId===$me['user_id']) continue;
?>
<dialog id="staff-save<?=$editId?>" class="staff-form">
  <h2><?=icon('staff')?> <?=$editId?'Edit employee':'Add employee'?></h2>
  <form method="post" class="stack" data-employee>
    <?php action('staff-save',$editId) ?>
    <label>Full name<input required name="full_name" value="<?=h($member['full_name']??'')?>" maxlength="100" dir="auto"></label>
    <label>Username<input required name="username" autocomplete="off" pattern="[a-zA-Z0-9._\-]{3,50}" value="<?=h($member['username']??'')?>" maxlength="50"></label>
    <div class="pair">
      <label>Role<select name="role" required>
        <option value="">Select a role</option>
        <?php foreach (Access::ROLES as $role=>$label): ?>
          <option value="<?=$role?>" <?=($member['role_code']??'')===$role?'selected':''?>><?=$label?></option>
        <?php endforeach ?>
      </select></label>
      <label>Account status<select name="active"><option value="1">Active</option><option value="0" <?=($member['active']??1)?'':'selected'?>>Disabled</option></select></label>
    </div>
    <label data-provider>Linked dentist<select name="dentist">
      <option value="">Choose a dentist</option>
      <?php foreach ($dentists as $d): ?><option value="<?=$d['id']?>" <?=($member['dentist_id']??0)===$d['id']?'selected':''?>><?=h($d['name'])?></option><?php endforeach ?>
    </select><small>Manage dentists under Clinic setup. Each dentist can have one account.</small></label>
    <label><?=$editId?'Reset password (optional)':'Initial password'?><input type="password" name="new_password" autocomplete="new-password" minlength="12" maxlength="72" <?=$editId?'':'required'?>></label>
    <small>Use at least 12 characters. <?=$editId?'Saving signs this employee out of all sessions.':'Employees can change their password from My account.'?></small>
    <button><?=$editId?'Save employee':'Create account'?></button>
  </form>
</dialog>
<?php endforeach ?>
