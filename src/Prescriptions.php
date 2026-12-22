<?php
declare(strict_types=1);

final class Prescriptions
{
    public const MAX_LINES = 12;

    public function __construct(private readonly Database $db) {}

    public function issue(int $patient, int $user, Input $input, mixed $lines): int
    {
        if (!is_array($lines) || !$lines || count($lines) > self::MAX_LINES) {
            throw new DomainException('Enter between 1 and 12 medications.');
        }
        return $this->db->transaction(function () use ($patient, $user, $input, $lines) {
            $issued = $input->pastOrToday('issued');
            $created = $this->db->query(
                'INSERT INTO prescriptions(patient_id,dentist_id,patient_name,birth_date,dentist_name,issued_on,notes,created_by)
                 SELECT p.id,d.id,p.name,p.dob,d.name,?,?,?
                 FROM patients p CROSS JOIN dentists d WHERE p.id=? AND d.id=? AND p.dob<=?',
                [$issued, $input->text('notes', 1000, true),
                 $user, $patient, $input->id('dentist'), $issued]
            );
            if (!$created->rowCount()) {
                throw new DomainException('Check the dentist, patient and issue date. The date cannot precede birth.');
            }
            $id = $this->db->insertId();
            foreach (array_values($lines) as $index => $line) {
                $row = new Input(is_array($line) ? $line : []);
                $this->db->query(
                    'INSERT INTO prescription_lines(prescription_id,line_no,medication,dose,directions,duration)
                     VALUES(?,?,?,?,?,?)',
                    [$id, $index + 1, $row->text('medication', 150), $row->text('dose'),
                     $row->text('directions', 300), $row->text('duration')]
                );
            }
            return $id;
        });
    }

    public function history(int $patient): array
    {
        $records = $this->db->query(
            'SELECT id, dentist_id, patient_name, birth_date, dentist_name dentist, issued_on, notes, voided_at, void_reason
             FROM prescriptions WHERE patient_id=? ORDER BY issued_on DESC,id DESC', [$patient]
        )->fetchAll(PDO::FETCH_UNIQUE);
        if (!$records) {
            return [];
        }
        $lines = $this->db->query(
            'SELECT l.* FROM prescription_lines l JOIN prescriptions r ON r.id=l.prescription_id
             WHERE r.patient_id=? ORDER BY l.line_no', [$patient]
        );
        foreach ($lines as $line) {
            if (isset($records[$line['prescription_id']])) {
                $records[$line['prescription_id']]['lines'][] = $line;
            }
        }
        return $records;
    }

    public function void(int $patient, int $user, Input $input): void
    {
        $result = $this->db->query(
            'UPDATE prescriptions SET voided_at=NOW(), voided_by=?, void_reason=?
             WHERE id=? AND patient_id=? AND voided_at IS NULL',
            [$user, $input->text('reason', 250), $input->id(), $patient]
        );
        if (!$result->rowCount()) {
            throw new DomainException('This prescription is unavailable or already void.');
        }
    }
}
