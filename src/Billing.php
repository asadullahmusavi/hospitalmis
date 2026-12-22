<?php
declare(strict_types=1);

final class Billing
{
    public function __construct(private readonly Database $db) {}

    public function pay(Input $input, int $user): void
    {
        $id = $input->id();
        $amount = $input->amount('amount');
        $method = $input->text('method');
        $this->db->transaction(function () use ($id, $amount, $method, $user) {
            $fee = $this->db->query('SELECT fee FROM treatments WHERE id=? FOR UPDATE', [$id])->fetchColumn();
            $paid = $this->db->query(
                'SELECT COALESCE(SUM(amount),0) FROM payments WHERE treatment_id=?', [$id]
            )->fetchColumn();
            if ($amount < 1 || $amount > $fee - $paid || !in_array($method, ['Cash','Card','Transfer'], true)) {
                throw new DomainException('Check the payment method and remaining balance.');
            }
            $this->db->query(
                'INSERT INTO payments(treatment_id,amount,method,received_by) VALUES(?,?,?,?)',
                [$id, $amount, $method, $user]
            );
        });
    }

    public function history(int $patient): array
    {
        $sql = 'SELECT p.* FROM payments p JOIN treatments t ON t.id=p.treatment_id
                JOIN appointments a ON a.id=t.appointment_id';
        if ($patient) {
            $sql .= ' WHERE a.patient_id=?';
        }
        $result = [];
        foreach ($this->db->query($sql . ' ORDER BY p.id DESC', $patient ? [$patient] : []) as $payment) {
            $result[$payment['treatment_id']][] = $payment;
        }
        return $result;
    }

    public function totals(): array
    {
        return $this->db->query(
            'SELECT (SELECT COALESCE(SUM(fee),0) FROM treatments) billed,
                COALESCE(SUM(amount),0) paid,
                COALESCE(SUM(IF(paid_at>=CURDATE(),amount,0)),0) collected FROM payments'
        )->fetch();
    }
}
