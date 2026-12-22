<?php
declare(strict_types=1);

/** A proposed service stays separate from billable treatment until its visit is complete. */
final class CarePlan
{
    public function __construct(private readonly Database $db) {}

    public function add(int $patient, Input $input, int $user): int
    {
        $due = $input->text('due', 10);
        if (!Input::validDate($due)) {
            throw new DomainException('Choose a valid follow-up date.');
        }
        $teeth = ToothSelection::fromList($input->text('tooth', 210, true));
        return $this->db->transaction(function () use ($patient, $input, $user, $due, $teeth) {
            $this->db->query(
                'INSERT INTO care_items(patient_id,service_id,estimate,due_on,notes,created_by)
                 VALUES(?,?,?,?,?,?)',
                [$patient, $input->id('service'), $input->amount('estimate'), $due,
                 $input->text('notes', 500, true), $user]
            );
            $id = $this->db->insertId();
            foreach ($teeth->codes as $code) {
                $this->db->query('INSERT INTO care_teeth(item_id,tooth) VALUES(?,?)', [$id,$code]);
            }
            return $id;
        });
    }

    public function withdraw(int $patient, int $id): void
    {
        $result = $this->db->query(
            'UPDATE care_items SET withdrawn_at=NOW() WHERE patient_id=? AND id=?
             AND appointment_id IS NULL AND withdrawn_at IS NULL', [$patient, $id]
        );
        if (!$result->rowCount()) {
            throw new DomainException('Only unscheduled items can be withdrawn.');
        }
    }

    public function items(int $patient = 0): array
    {
        $sql = "SELECT c.*, e.model, p.name patient, p.phone, s.name service, a.starts_at,
                COALESCE(a.status, 'Planned') status,
                (SELECT GROUP_CONCAT(tooth ORDER BY tooth SEPARATOR ', ') FROM care_teeth
                 WHERE item_id=c.id) teeth
                FROM care_items c JOIN services s ON s.id=c.service_id
                JOIN patients p ON p.id=c.patient_id
                LEFT JOIN appointments a ON a.id=c.appointment_id
                LEFT JOIN studio_entries e ON e.item_id=c.id
                WHERE c.withdrawn_at IS NULL";
        $sql .= $patient ? ' AND c.patient_id=?' : ' AND c.appointment_id IS NULL';
        return $this->db->query($sql.' ORDER BY c.due_on, c.id', $patient ? [$patient] : [])->fetchAll();
    }

    public function dueCount(): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM care_items WHERE due_on<=CURDATE()
             AND appointment_id IS NULL AND withdrawn_at IS NULL'
        )->fetchColumn();
    }
}
