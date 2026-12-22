<?php
declare(strict_types=1);

final class PatientRecords
{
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
        return $patient;
    }

    public function save(array $data, int $user, int $id = 0): int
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
        $selection = ToothSelection::fromForm($data['teeth'] ?? []);

        return $this->db->transaction(function () use ($fields, $concern, $selection, $user, $id) {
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
                $this->db->query('INSERT INTO intake_teeth(patient_id,tooth) VALUES(?,?)', [$id, $code]);
            }
            return $id;
        });
    }
}
