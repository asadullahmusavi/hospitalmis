<?php
declare(strict_types=1);

final class Appointments
{
    public function __construct(private readonly Database $db) {}

    private function slot(Input $input): string
    {
        $day = $input->text('day', 10);
        $time = $input->text('time', 5);
        if (!Input::validDate($day) || !preg_match('/^(0[0-9]|1[0-9]|2[0-3]):(00|30)$/D', $time)) {
            throw new DomainException('Select a date and a half-hour slot.');
        }
        return "$day $time";
    }

    public function busyTimes(Input $input): array
    {
        $day = $input->text('day', 10);
        if (!Input::validDate($day)) {
            throw new DomainException('Choose a valid date.');
        }
        $except = $input->text('except', 10, true);
        return $this->db->query(
            "SELECT DISTINCT TIME_FORMAT(starts_at,'%H:%i') FROM appointments
             WHERE starts_at>=? AND starts_at<DATE_ADD(?,INTERVAL 1 DAY)
             AND status!='Cancelled' AND (patient_id=? OR dentist_id=?) AND id<>?",
            [$day, $day, $input->id('patient'), $input->id('dentist'), $except === '' ? 0 : $input->id('except')]
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function book(Input $input): void
    {
        $this->db->transaction(function () use ($input) {
            $patient = $input->id('patient');
            $service = $input->id('service');
            $this->db->query(
                'INSERT INTO appointments(patient_id,dentist_id,service_id,starts_at) VALUES(?,?,?,?)',
                [$patient, $input->id('dentist'), $service, $this->slot($input)]
            );
            if ($input->text('item', 10, true) !== '') {
                $linked = $this->db->query(
                    'UPDATE care_items SET appointment_id=? WHERE id=? AND patient_id=? AND service_id=?
                     AND appointment_id IS NULL AND withdrawn_at IS NULL',
                    [$this->db->insertId(), $input->id('item'), $patient, $service]
                );
                if (!$linked->rowCount()) {
                    throw new DomainException('That plan item is no longer available for this patient and service.');
                }
            }
        });
    }

    public function reschedule(Input $input): void
    {
        $this->db->transaction(function () use ($input) {
            $id = $input->id();
            $this->db->query('SELECT id FROM appointments WHERE id=? FOR UPDATE', [$id]);
            $result = $this->db->query(
                "UPDATE appointments SET starts_at=?, dentist_id=? WHERE id=? AND status='Booked'
                 AND NOT EXISTS (SELECT 1 FROM visit_flow WHERE appointment_id=?)",
                [$this->slot($input), $input->id('dentist'), $id, $id]
            );
            if (!$result->rowCount()) {
                throw new DomainException('Choose a different slot or dentist before check-in.');
            }
        });
    }

    public function cancel(int $id): void
    {
        $this->db->transaction(function () use ($id) {
            $this->changeStatus($id, 'Cancelled');
            $this->db->query('UPDATE care_items SET appointment_id=NULL WHERE appointment_id=?', [$id]);
        });
    }

    private function changeStatus(int $id, string $status): void
    {
        $sql = "UPDATE appointments SET status=? WHERE id=? AND status='Booked'";
        if ($status === 'Completed') {
            $sql .= ' AND (starts_at<=NOW() OR EXISTS (SELECT 1 FROM visit_flow
                         WHERE appointment_id=appointments.id AND seated_at IS NOT NULL))';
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

    public function visits(string $day = '', int $patient = 0, bool $bills = false, bool $preview = false): array
    {
        // The single-tooth field is retained for visits completed before the chart upgrade.
        $sql = "SELECT a.*, p.name patient, p.phone, p.allergies, d.name dentist, s.name service, s.price,
                t.id bill, COALESCE(tt.codes,t.tooth) tooth, t.notes, t.fee, COALESCE(b.paid,0) paid,
                it.codes intake, i.concern, f.arrived_at, f.seated_at, c.estimate,
                e.model planned_model, c.notes plan_notes, c.id plan_id,
                (SELECT GROUP_CONCAT(tooth ORDER BY tooth SEPARATOR ', ') FROM care_teeth
                 WHERE item_id=c.id) planned_teeth
            FROM appointments a JOIN patients p ON p.id=a.patient_id
            JOIN dentists d ON d.id=a.dentist_id JOIN services s ON s.id=a.service_id
            LEFT JOIN visit_flow f ON f.appointment_id=a.id
            LEFT JOIN care_items c ON c.appointment_id=a.id
            LEFT JOIN studio_entries e ON e.item_id=c.id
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
        $sql .= ' ORDER BY a.starts_at ' . ($day ? 'ASC' : 'DESC');
        if ($patient && $preview) {
            $sql .= ' LIMIT 3';
        }
        return $this->db->query($sql, $params)->fetchAll();
    }
}
