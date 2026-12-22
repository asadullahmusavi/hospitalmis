<?php
declare(strict_types=1);

final class Clinic
{
    public readonly Purchasing $purchasing;
    public readonly Returns $returns;
    public readonly Payroll $payroll;
    public readonly Inventory $inventory;
    public readonly Staff $staff;
    public readonly Attendance $attendance;
    public readonly Backups $backups;
    public readonly PatientRecords $patients;
    public readonly Appointments $appointments;
    public readonly CarePlan $plans;
    public readonly VisitQueue $queue;
    public readonly Billing $billing;
    public readonly Prescriptions $prescriptions;
    public readonly PatientImages $images;
    public readonly Expenses $expenses;
    public readonly FinancialReport $reports;

    public function __construct(private readonly Database $db)
    {
        $this->purchasing=new Purchasing($db);
        $this->returns=new Returns($db);
        $this->payroll=new Payroll($db);
        $this->inventory=new Inventory($db);
        $this->staff = new Staff($db);
        $this->attendance = new Attendance($db);
        $this->backups = new Backups($db);
        $this->patients = new PatientRecords($db);
        $this->appointments = new Appointments($db);
        $this->plans = new CarePlan($db);
        $this->queue = new VisitQueue($db);
        $this->billing = new Billing($db);
        $this->prescriptions = new Prescriptions($db);
        $this->images = new PatientImages($db);
        $this->expenses = new Expenses($db);
        $this->reports = new FinancialReport($db);
    }

    public function authenticate(string $username, string $password): int
    {
        return $this->staff->authenticate($username,$password)[0];
    }

    public function assigned(Access $access,string $task,Input $input): bool
    {
        if ($access->person['role_code'] !== 'dentist') return true;
        $dentist = match ($task) {
            'prescribe' => $input->id('dentist'),
            'void-rx' => $this->db->query('SELECT dentist_id FROM prescriptions WHERE id=?',[$input->id()])->fetchColumn(),
            'complete' => $this->db->query('SELECT dentist_id FROM appointments WHERE id=?',[$input->id()])->fetchColumn(),
            default => $access->person['dentist_id']
        };
        return $access->assigned((int)$dentist);
    }

    public function save(string $action, array $data, int $user): void
    {
        $input = new Input($data);
        match ($action) {
            'book' => $this->appointments->book($input),
            'arrive', 'seat' => $this->queue->advance($input->id(), $action === 'seat'),
            'reschedule' => $this->appointments->reschedule($input),
            'cancel' => $this->appointments->cancel($input->id()),
            'complete' => $this->appointments->complete($input, $user),
            'pay' => $this->billing->pay($input, $user),
            'dentist' => $this->db->query(
                'INSERT INTO dentists(name,specialty) VALUES(?,?)',
                [$input->text('name'), $input->text('specialty', 80)]
            ),
            'service' => $this->db->query(
                'INSERT INTO services(name,price) VALUES(?,?)',
                [$input->text('name'), $input->amount('price')]
            ),
            default => throw new DomainException('Unknown action.')
        };
    }

    public function dentists(): array
    {
        return $this->db->query('SELECT * FROM dentists ORDER BY name')->fetchAll();
    }

    public function services(): array
    {
        return $this->db->query('SELECT * FROM services ORDER BY name')->fetchAll();
    }

    public function week(): array
    {
        $counts = $this->db->query(
            "SELECT DATE(starts_at),COUNT(*) FROM appointments
             WHERE starts_at>=CURDATE()-INTERVAL 6 DAY AND starts_at<CURDATE()+INTERVAL 1 DAY
             AND status!='Cancelled' GROUP BY DATE(starts_at)"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
        $week = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = strtotime("-$i days");
            $week[date('D', $day)] = $counts[date('Y-m-d', $day)] ?? 0;
        }
        return $week;
    }
}
