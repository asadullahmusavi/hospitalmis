<dialog id="expense">
  <h2><?=icon('expenses')?> Add expense</h2>
  <form class="stack" method="post">
    <?php action('expense') ?>
    <div class="pair">
      <label>Paid on<input type="date" name="spent" required value="<?=$today?>" max="<?=$today?>"></label>
      <label>Amount (AFN)<input type="number" name="amount" min="1" max="99999999" required></label>
    </div>
    <label>Payee<input name="payee" maxlength="120" placeholder="Supplier, company or person" dir="auto" required></label>
    <div class="pair">
      <label>Category<select name="category" required>
        <option value="">Choose category</option>
        <?php foreach (Expenses::CATEGORIES as $category): ?><option><?=$category?></option><?php endforeach ?>
      </select></label>
      <label>Payment method<select name="method" required>
        <?php foreach (Expenses::METHODS as $method): ?><option><?=$method?></option><?php endforeach ?>
      </select></label>
    </div>
    <label>Notes or receipt reference<textarea name="description" dir="auto" maxlength="300" rows="3"></textarea></label>
    <button>Save expense</button>
  </form>
</dialog>
