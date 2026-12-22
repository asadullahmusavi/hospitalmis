<form class="row panel calendar">
  <input type="hidden" name="p" value="schedule">
  <div class="actions">
    <a class="button secondary" title="Previous day" href="?p=schedule&day=<?=date('Y-m-d',strtotime("$day -1 day"))?>"><?=icon('back')?></a>
    <input aria-label="Appointment date" name="day" type="date" value="<?=$day?>" required>
    <a class="button secondary" title="Next day" href="?p=schedule&day=<?=date('Y-m-d',strtotime("$day +1 day"))?>"><?=icon('arrow')?></a>
    <button>View date</button>
  </div>
  <a href="?p=schedule">Today</a>
</form>
