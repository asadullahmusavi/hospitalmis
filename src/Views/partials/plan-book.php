<?php if (!$access->can('schedule')) return ?>
<button class="link" data-open="book" data-item="<?=$item['id']?>" data-patient="<?=$item['patient_id']?>"
        data-estimate="<?=money($item['estimate'])?>" data-service="<?=$item['service_id']?>" data-date="<?=max($today,$item['due_on'])?>">
  <?=icon('schedule')?> Book
</button>
