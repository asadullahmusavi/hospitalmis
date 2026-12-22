    <?php if ($error):
      $retry = match ($task) {
          'terms','receive','issue','payroll-pay'=>$task.(int)($_POST['id']??0),
          'item'=>'item',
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
          'day','time','patient','dentist','service','notes','tooth','fee','name','price','specialty','amount','method','due','estimate','item',
          'full_name','username','role','active','status','start_time','end_time','file','salary','hours_target','rate','bonus','deduction','sku','unit','minimum','quantity','expires','batch','cost','issued','captured','type','reason','spent','description','payee','category'
      ]));
    ?>
      <div class="error" role="alert" data-retry="<?=h($retry)?>" data-values="<?=h(json_encode($submitted))?>"><?=h($error)?></div>
    <?php endif ?>
    <?php if ($flash): ?><div class="ok" role="status"><?=icon('check')?> <?=h($flash)?></div><?php endif ?>
