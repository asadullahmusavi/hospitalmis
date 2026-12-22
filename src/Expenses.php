<?php
declare(strict_types=1);

final class Expenses
{
    public const CATEGORIES = ['Dental supplies','Laboratory','Equipment','Rent','Payroll','Utilities','Maintenance','Other'];
    public const METHODS = ['Cash','Card','Transfer'];

    public function __construct(private readonly Database $db) {}

    public function record(Input $input, int $user): int
    {
        $amount = $input->amount('amount');
        if ($amount < 1) {
            throw new DomainException('Expenses must be greater than zero AFN.');
        }
        $this->db->query(
            'INSERT INTO expenses(spent_on,category,payee,description,method,amount,recorded_by)
             VALUES(?,?,?,?,?,?,?)',
            [$input->pastOrToday('spent'), $input->choice('category', self::CATEGORIES),
             $input->text('payee', 120), $input->text('description', 300, true),
             $input->choice('method', self::METHODS), $amount, $user]
        );
        return $this->db->insertId();
    }

    public function void(Input $input, int $user): void
    {
        $changed = $this->db->query(
            'UPDATE expenses SET voided_at=NOW(),voided_by=?,void_reason=? WHERE id=? AND voided_at IS NULL AND id NOT IN (SELECT expense_id FROM payslips) AND id NOT IN (SELECT expense_id FROM supplier_payments)',
            [$user,$input->text('reason',250),$input->id()]
        );
        if (!$changed->rowCount()) {
            throw new DomainException('This expense is unavailable or already void.');
        }
    }

    public function ledger(ReportPeriod $period): array
    {
        return $this->db->query(
            'SELECT *,(EXISTS(SELECT 1 FROM payslips WHERE expense_id=expenses.id) OR EXISTS(SELECT 1 FROM supplier_payments WHERE expense_id=expenses.id)) locked FROM expenses WHERE spent_on>=? AND spent_on<? ORDER BY spent_on DESC,id DESC',
            $period->bounds()
        )->fetchAll();
    }
}
