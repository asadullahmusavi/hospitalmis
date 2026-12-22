<?php
declare(strict_types=1);
require_once __DIR__.'/Database.php';
date_default_timezone_set('Asia/Kabul');

final class Clinic
{
    public function __construct(private readonly Database $db) {}

    public function authenticate(string $username, string $password): int
    {
        $user = $this->db->query('SELECT * FROM users WHERE username=?',[$username])->fetch();
        if (!$user || !password_verify($password,$user['password_hash'])) {
            throw new DomainException('Incorrect username or password.');
        }
        return $user['id'];
    }

    public static function validDate(string $day): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d',$day);
        return $date && $date->format('Y-m-d') === $day && $day >= '1900-01-01';
    }

    private static function amount(string $value): int
    {
        if (!preg_match('/^[0-9]{1,8}$/D',$value)) {
            throw new DomainException('Use a whole AFN amount up to 99,999,999.');
        }
        return (int)$value;
    }

    public function save(string $action, array $data, int $user): void
    {
        $get = static fn($key) => trim((string)($data[$key] ?? ''));
        $id = (int)$get('id');
        $name = $get('name');
        if (in_array($action,['patient','dentist','service']) && $name==='') {
            throw new DomainException('Enter a name.');
        }
        switch ($action) {
            case 'patient':
                $phone = preg_replace('/[ -]/','',$get('phone'));
                if (!preg_match('/^(?:0|[+]93)7[0-9]{8}$/D',$phone)) {
                    throw new DomainException('Enter a mobile number like 07XX XXX XXX or +937XX XXX XXX.');
                }
                if (!self::validDate($get('dob')) || $get('dob')>date('Y-m-d') || !$get('city')) {
                    throw new DomainException('Check the birth date and city.');
                }
                $values = [$name,'0'.substr($phone,-9),$get('dob'),$get('city'),$get('allergies')];
                if ($id) {
                    $this->db->query('UPDATE patients SET name=?,phone=?,dob=?,city=?,allergies=? WHERE id=?',[...$values,$id]);
                } else {
                    $this->db->query('INSERT INTO patients(name,phone,dob,city,allergies) VALUES(?,?,?,?,?)',$values);
                }
                break;
            case 'dentist':
                if (!$get('specialty')) throw new DomainException('Enter a specialty.');
                $this->db->query('INSERT INTO dentists(name,specialty) VALUES(?,?)',[$name,$get('specialty')]);
                break;
            case 'service':
                $this->db->query('INSERT INTO services(name,price) VALUES(?,?)',[$name,self::amount($get('price'))]);
                break;
            case 'book':
                if (!self::validDate($get('day')) || !preg_match('/^(0[0-9]|1[0-9]|2[0-3]):(00|30)$/D',$get('time'))) {
                    throw new DomainException('Select a date and a half-hour slot.');
                }
                $this->db->query('INSERT INTO appointments(patient_id,dentist_id,service_id,starts_at) VALUES(?,?,?,?)',
                    [$get('patient'),$get('dentist'),$get('service'),$get('day').' '.$get('time')]);
                break;
            case 'cancel':
            case 'complete':
                $this->db->transaction(function() use ($id,$action,$get,$user) {
                    $status = $action==='cancel' ? 'Cancelled' : 'Completed';
                    $sql = "UPDATE appointments SET status=? WHERE id=? AND status='Booked'";
                    if ($action==='complete') $sql.=' AND starts_at<=NOW()';
                    if (!$this->db->query($sql,[$status,$id])->rowCount()) {
                        throw new DomainException('Check the appointment status and start time.');
                    }
                    if ($action==='cancel') return;
                    $tooth = $get('tooth');
                    if ($tooth!=='' && !preg_match('/^([1-4][1-8]|[5-8][1-5])$/D',$tooth)) {
                        throw new DomainException('Use a two-digit FDI tooth number or leave blank.');
                    }
                    if (!$get('notes')) throw new DomainException('Enter treatment notes.');
                    $this->db->query('INSERT INTO treatments(appointment_id,tooth,notes,fee,recorded_by) VALUES(?,?,?,?,?)',
                        [$id,$tooth?:null,$get('notes'),self::amount($get('fee')),$user]);
                });
                break;
            case 'pay':
                $this->recordPayment($id,$get('amount'),$get('method'),$user);
                break;
            default: throw new DomainException('Unknown action.');
        }
    }

    private function recordPayment(int $id, string $value, string $method, int $user): void
    {
        $this->db->transaction(function() use ($id,$value,$method,$user) {
            $fee = $this->db->query('SELECT fee FROM treatments WHERE id=? FOR UPDATE',[$id])->fetchColumn();
            $paid = $this->db->query('SELECT COALESCE(SUM(amount),0) FROM payments WHERE treatment_id=?',[$id])->fetchColumn();
            $amount = self::amount($value);
            if ($amount<1 || $amount>$fee-$paid || !in_array($method,['Cash','Card','Transfer'],true)) {
                throw new DomainException('Check the payment method and remaining balance.');
            }
            $this->db->query('INSERT INTO payments(treatment_id,amount,method,received_by) VALUES(?,?,?,?)',
                [$id,$amount,$method,$user]);
        });
    }

    public function visits(string $day='', int $patient=0, bool $bills=false): array
    {
        $sql = "SELECT a.*,p.name patient,p.phone,p.allergies,d.name dentist,s.name service,s.price,
            t.id bill,t.tooth,t.notes,t.fee,COALESCE(b.paid,0) paid
            FROM appointments a JOIN patients p ON p.id=a.patient_id
            JOIN dentists d ON d.id=a.dentist_id JOIN services s ON s.id=a.service_id
            LEFT JOIN treatments t ON t.appointment_id=a.id
            LEFT JOIN (SELECT treatment_id,SUM(amount) paid FROM payments GROUP BY treatment_id) b ON b.treatment_id=t.id
            WHERE 1=1";
        $params=[];
        if ($day) {
            $sql.=' AND a.starts_at>=? AND a.starts_at<DATE_ADD(?,INTERVAL 1 DAY)';
            $params=[$day,$day];
        }
        if ($patient) {
            $sql.=' AND p.id=?';
            $params[]=$patient;
        }
        if ($bills) $sql.=' AND t.id IS NOT NULL';
        return $this->db->query($sql.' ORDER BY a.starts_at '.($day?'ASC':'DESC'),$params)->fetchAll();
    }
}
