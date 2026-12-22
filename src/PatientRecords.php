<?php
declare(strict_types=1);

final class PatientRecords
{
    public const FINDINGS = ['Review', 'Decay', 'Fracture', 'Missing', 'Filling', 'Crown'];

    public function __construct(private readonly Database $db) {}

    public function directory(): array
    {
        return $this->db->query(
            'SELECT id, name, phone, dob, city FROM patients ORDER BY id DESC'
        )->fetchAll(PDO::FETCH_UNIQUE);
    }

    public function find(int $id): array
    {
        $patient = $this->db->query(
            'SELECT p.*, i.concern FROM patients p
             LEFT JOIN patient_intakes i ON i.patient_id = p.id WHERE p.id = ?', [$id]
        )->fetch();
        if (!$patient) {
            throw new DomainException('Patient not found.');
        }
        $patient['teeth'] = $this->db->query(
            'SELECT tooth FROM intake_teeth WHERE patient_id = ? ORDER BY tooth', [$id]
        )->fetchAll(PDO::FETCH_COLUMN);
        $patient['findings'] = $this->db->query(
            'SELECT tooth, finding FROM tooth_findings WHERE patient_id=?', [$id]
        )->fetchAll(PDO::FETCH_KEY_PAIR);
        return $patient;
    }

    public function tabCounts(int $id): array
    {
        return $this->db->query(
            'SELECT (SELECT COUNT(*) FROM prescriptions WHERE patient_id=?) rx,
                    (SELECT COUNT(*) FROM patient_xrays WHERE patient_id=? AND archived_at IS NULL) xrays,
                    (SELECT COUNT(*) FROM appointments WHERE patient_id=?) history',
            [$id, $id, $id]
        )->fetch();
    }

    public function save(array $data, int $user, int $id = 0, bool $clinical = true): int
    {
        $input = new Input($data);
        $phone = preg_replace('/[ ()-]/', '', $input->text('phone', 30));
        if (!preg_match('/^(?:0|[+]93)?7[0-9]{8}$/D', $phone)) {
            throw new DomainException('Enter an Afghan mobile number such as 070 123 4567.');
        }
        $dob = $input->text('dob', 10);
        if (!Input::validDate($dob) || $dob > date('Y-m-d')) {
            throw new DomainException('Check the date of birth.');
        }
        $fields = [
            $input->text('name'), '0' . substr($phone, -9), $dob,
            $input->text('city', 80), $input->text('allergies', 250, true)
        ];
        $concern = $input->text('concern', 500, true);
        if (!$clinical) {
            // Keep allergies and chart data intact during front desk edits.
            array_pop($fields);
            if ($id) {
                $this->db->query('UPDATE patients SET name=?, phone=?, dob=?, city=? WHERE id=?',[...$fields,$id]);
                return $id;
            }
            $this->db->query('INSERT INTO patients(name,phone,dob,city) VALUES(?,?,?,?)',$fields);
            return $this->db->insertId();
        }
        $selection = ToothSelection::fromForm($data['teeth'] ?? []);

        $findings = $data['findings'] ?? [];
        if (!is_array($findings)) {
            throw new DomainException('Check the dental chart.');
        }
        return $this->db->transaction(function () use ($fields, $concern, $selection, $findings, $user, $id) {
            if ($id) {
                $this->db->query(
                    'UPDATE patients SET name=?, phone=?, dob=?, city=?, allergies=? WHERE id=?',
                    [...$fields, $id]
                );
            } else {
                $this->db->query(
                    'INSERT INTO patients(name,phone,dob,city,allergies) VALUES(?,?,?,?,?)', $fields
                );
                $id = $this->db->insertId();
            }
            $this->db->query(
                'INSERT INTO patient_intakes(patient_id,concern,updated_by) VALUES(?,?,?)
                 ON DUPLICATE KEY UPDATE concern=?, updated_by=?, updated_at=CURRENT_TIMESTAMP',
                [$id, $concern, $user, $concern, $user]
            );
            $this->db->query('DELETE FROM intake_teeth WHERE patient_id=?', [$id]);
            foreach ($selection->codes as $code) {
                $finding = $findings[$code] ?? 'Review';
                if (!in_array($finding, self::FINDINGS, true)) {
                    throw new DomainException('Choose a valid finding for each tooth.');
                }
                $this->db->query('INSERT INTO intake_teeth(patient_id,tooth) VALUES(?,?)', [$id, $code]);
                if ($finding !== 'Review') {
                    $this->db->query('INSERT INTO tooth_findings(patient_id,tooth,finding) VALUES(?,?,?)',
                        [$id, $code, $finding]);
                }
            }
            return $id;
        });
    }
}
