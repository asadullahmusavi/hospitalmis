<?php require __DIR__.'/partials/role-cards.php' ?>
<form method="post" class="panel matrix" id="matrix" data-total="<?=$moduleCount?>">
  <?php action('permissions') ?><input type="hidden" name="matrix" value="1">
  <div class="panel-head">
    <h2><?=icon('roles')?> Permission matrix</h2>
    <span class="status-note" data-change-count role="status">All changes saved</span>
  </div>
  <div class="matrix-scroll">
    <table>
      <thead><tr><th>Access area</th>
        <?php foreach (Access::ROLES as $role=>$label): ?><th scope="col" class="<?=$role?>"><?=icon($role)?> <?=$label?></th><?php endforeach ?>
      </tr></thead>
      <tbody>
      <?php foreach (Access::GROUPS+['Administrator only'=>Access::ADMIN_ONLY] as $group=>$choices): ?>
        <tr class="group"><th colspan="5" scope="rowgroup"><?=$group?></th></tr>
        <?php foreach ($choices as $key=>$text): ?>
          <tr>
            <th scope="row"><?=$text?></th>
            <?php foreach (Access::ROLES as $role=>$label): ?>
              <td class="<?=$role?>" data-label="<?=$label?>">
                <?php if ($role==='admin'): ?><span class="granted" aria-label="Always allowed"><?=icon('check')?></span>
                <?php elseif (isset(Access::ADMIN_ONLY[$key])): ?><span class="locked" aria-label="Restricted"><?=icon('lock')?></span>
                <?php else: ?>
                  <label class="switch">
                    <input type="checkbox" role="switch" aria-label="<?=$label?> · <?=$text?>" name="grants[<?=$role?>][]" value="<?=$key?>"
                      data-role="<?=$role?>" data-requires="<?=Access::DEPENDS[$key]??''?>" <?=in_array($key,$permissions[$role],true)?'checked':''?>>
                    <span></span>
                  </label>
                <?php endif ?>
              </td>
            <?php endforeach ?>
          </tr>
        <?php endforeach ?>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <div class="matrix-note"><?=icon('lock')?> <span>Administrators keep full access. Staff can always manage their own password and clock. Related permissions adjust together.</span></div>
</form>
