<?php
declare(strict_types=1);

final class Appointments
{
    public function __construct(private readonly Database $db) {}

    public function book(Input $input): void
    {
        $day = $input->text('day', 10);
        $time = $input->text('time', 5);
        if (!Input::validDate($day) || !preg_match('/^(0[0-9]|1[0-9]|2[0-3]):(00|30)$/D', $time)) {
            throw new DomainException('Select a date and a half-hour slot.');
        }
        $this->db->query(
            'INSERT INTO appointments(patient_id,dentist_id,service_id,starts_at) VALUES(?,?,?,?)',
            [$input->id('patient'), $input->id('dentist'), $input->id('service'), "$day $time"]
        );
    }

    public function cancel(int $id): void
    {
        $this->changeStatus($id, 'Cancelled');
    }

    private function changeStatus(int $id, string $status): void
    {
        $sql = "UPDATE appointments SET status=? WHERE id=? AND status='Booked'";
        if ($status === 'Completed') {
            $sql .= ' AND starts_at<=NOW()';
        }
        if (!$this->db->query($sql, [$status, $id])->rowCount()) {
            throw new DomainException('Check the appointment status and start time.');
        }
    }

    public function complete(Input $input, int $user): void
    {
        $id = $input->id();
        $selection = ToothSelection::fromList($input->text('tooth', 210, true));
        $this->db->transaction(function () use ($id, $input, $selection, $user) {
            $this->changeStatus($id, 'Completed');
            $this->db->query(
                'INSERT INTO treatments(appointment_id,notes,fee,recorded_by) VALUES(?,?,?,?)',
                [$id, $input->text('notes', 5000), $input->amount('fee'), $user]
            );
            $bill = $this->db->insertId();
            foreach ($selection->codes as $code) {
                $this->db->query('INSERT INTO treatment_teeth(treatment_id,tooth) VALUES(?,?)', [$bill,$code]);
            }
        });
    }

    public function visits(string $day = '', int $patient = 0, bool $bills = false): array
    {
        // The single-tooth field is retained for visits completed before the chart upgrade.
        $sql = "SELECT a.*, p.name patient, p.phone, p.allergies, d.name dentist, s.name service, s.price,
                t.id bill, COALESCE(tt.codes,t.tooth) tooth, t.notes, t.fee, COALESCE(b.paid,0) paid,
                it.codes intake, i.concern
            FROM appointments a JOIN patients p ON p.id=a.patient_id
            JOIN dentists d ON d.id=a.dentist_id JOIN services s ON s.id=a.service_id
            LEFT JOIN patient_intakes i ON i.patient_id=p.id
            LEFT JOIN (SELECT patient_id, GROUP_CONCAT(tooth ORDER BY tooth SEPARATOR ', ') codes
                       FROM intake_teeth GROUP BY patient_id) it ON it.patient_id=p.id
            LEFT JOIN treatments t ON t.appointment_id=a.id
            LEFT JOIN (SELECT treatment_id, GROUP_CONCAT(tooth ORDER BY tooth SEPARATOR ', ') codes
                       FROM treatment_teeth GROUP BY treatment_id) tt ON tt.treatment_id=t.id
            LEFT JOIN (SELECT treatment_id,SUM(amount) paid FROM payments GROUP BY treatment_id) b ON b.treatment_id=t.id
            WHERE 1=1";
        $params = [];
        if ($day) {
            $sql .= ' AND a.starts_at>=? AND a.starts_at<DATE_ADD(?,INTERVAL 1 DAY)';
            $params = [$day, $day];
        }
        if ($patient) {
            $sql .= ' AND p.id=?';
            $params[] = $patient;
        }
        if ($bills) {
            $sql .= ' AND t.id IS NOT NULL';
        }
        return $this->db->query($sql . ' ORDER BY a.starts_at ' . ($day ? 'ASC' : 'DESC'), $params)->fetchAll();
    }
}
