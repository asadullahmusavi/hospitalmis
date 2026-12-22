    <?php if ($error):
      $retry = match ($task) {
          'terms','receive','issue','payroll-pay'=>$task.(int)($_POST['id']??0),
          'item'=>'item','purchase'=>'purchase','supplier'=>'supplier'.(int)($_POST['id']??0),
          'adjust'=>'adjust'.(int)($_POST['employee']??0),
          'staff-save'=>'staff-save'.(int)($_POST['id']??0),
          'password','recover','backup','book','dentist','service','plan','prescribe','upload','expense' => $task,
          'void-rx','void-expense' => $task.(int)($_POST['id']??0),
          'reschedule' => 'move'.(int)($_POST['id']??0),
          'complete' => 'visit'.(int)($_POST['id']??0),
          'pay' => 'bill'.(int)($_POST['id']??0),
          default => ''
      };
      $submitted = array_intersect_key($_POST, array_flip([
          'supplier','invoice','received','address','phone','day','time','patient','dentist','service','notes','tooth','fee','name','price','specialty','amount','method','due','estimate','item',
          'full_name','username','role','active','status','start_time','end_time','file','salary','overtime_percent','leave_hours','leave_limit','hours_target','rate','bonus','deduction','sku','unit','minimum','quantity','expires','batch','cost','issued','captured','type','reason','spent','description','payee','category'
      ]));
      if ($task==='purchase' && is_array($_POST['rows']??null)) {
          $submitted['rows']=array_slice(array_values($_POST['rows']),0,50);
      }
    ?>
      <div class="error" role="alert" data-retry="<?=h($retry)?>" data-values="<?=h(json_encode($submitted))?>"><?=h($error)?></div>
    <?php endif ?>
    <?php if ($flash): ?><div class="ok" role="status"><?=icon('check')?> <?=h($flash)?></div><?php endif ?>
