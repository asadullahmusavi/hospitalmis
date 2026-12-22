<?php
declare(strict_types=1);

final class Attendance
{
    public function __construct(private readonly Database $db) {}

    public function current(int $user): ?array
    {
        return $this->db->query('SELECT * FROM attendance WHERE employee_id=? AND work_day=CURDATE()',[$user])->fetch() ?: null;
    }

    public function punch(int $user,bool $out): void
    {
        if ($out) {
            $changed=$this->db->query("UPDATE attendance SET clock_out=CURTIME(),recorded_by=?
                WHERE employee_id=? AND work_day=CURDATE() AND status='Present' AND clock_out IS NULL",[$user,$user]);
            if (!$changed->rowCount()) throw new DomainException('There is no open shift today.');
        } else {
            if ($this->current($user)) throw new DomainException('Attendance has already been recorded for today.');
            $this->db->query("INSERT INTO attendance(employee_id,work_day,status,clock_in,recorded_by)
                VALUES(?,CURDATE(),'Present',CURTIME(),?)",[$user,$user]);
        }
    }

    private function time(Input $input,string $field,string $day): ?string
    {
        $value=$input->text($field,5,true);
        if ($value==='') return null;
        if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/D',$value) || "$day $value">date('Y-m-d H:i')) {
            throw new DomainException('Enter a valid time up to the current Kabul time.');
        }
        return $value;
    }

    public function adjust(Access $actor,Input $input): void
    {
        $day=$input->pastOrToday('work_day');
        $employee=$input->id('employee');
        $state=$input->choice('status',['Present','Absent','Leave']);
        $start=$state==='Present' ? $this->time($input,'start_time',$day) : null;
        $end=$state==='Present' ? $this->time($input,'end_time',$day) : null;
        if ($state==='Present' && (!$start || ($end && $end<$start))) {
            throw new DomainException('Enter a clock-in time and check the order of both times.');
        }
        $note=$input->text('reason',180);
        $this->db->transaction(function () use ($actor,$employee,$day,$state,$start,$end,$note) {
            $values=[$state,$start,$end,$note,$actor->person['user_id']];
            $this->db->query('INSERT INTO attendance(employee_id,work_day,status,clock_in,clock_out,note,recorded_by)
                VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE status=?, clock_in=?, clock_out=?, note=?, recorded_by=?',
                [$employee,$day,...$values,...$values]);
            (new Staff($this->db))->log($actor->person['username'],"Attendance #$employee · $day · $state $start $end · $note");
        });
    }

    public function day(string $day,?int $user): array
    {
        return $this->db->query("SELECT e.user_id,e.full_name,e.role_code,a.status,a.clock_in,a.clock_out,a.note,
            TIME_TO_SEC(TIMEDIFF(a.clock_out,a.clock_in)) seconds,u.username recorder
            FROM employees e LEFT JOIN attendance a ON a.employee_id=e.user_id AND a.work_day=?
            LEFT JOIN users u ON a.recorded_by=u.id
            WHERE (e.active=1 OR a.employee_id IS NOT NULL) AND (? IS NULL OR e.user_id=?)
            ORDER BY e.full_name", [$day,$user,$user])->fetchAll();
    }

    public function month(string $day,?int $user): array
    {
        return $this->db->query('SELECT a.*,e.full_name,u.username recorder,
            TIME_TO_SEC(TIMEDIFF(a.clock_out,a.clock_in)) seconds
            FROM attendance a JOIN employees e ON a.employee_id=e.user_id
            JOIN users u ON a.recorded_by=u.id
            WHERE work_day BETWEEN ? AND ? AND (? IS NULL OR a.employee_id=?)
            ORDER BY work_day DESC,e.full_name',[substr($day,0,7).'-01',date('Y-m-t',strtotime($day)),$user,$user])->fetchAll();
    }

    public static function hours(int $seconds): string
    {
        return sprintf('%dh %02dm',intdiv($seconds,3600),intdiv($seconds%3600,60));
    }

    public function export(array $records): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="attendance.csv"');
        $out=fopen('php://output','wb');
        fputcsv($out,['Date','Employee ID','Name','Status','Clock in','Clock out','Worked'],',','"','');
        foreach ($records as $row) {
            $name=$row['full_name'];
            if (preg_match('/^\s*[=+@-]/u',$name)) $name="'".$name;
            fputcsv($out,[$row['work_day'],$row['employee_id'],$name,$row['status'],$row['clock_in'],
                $row['clock_out'],$row['seconds']===null?'':self::hours((int)$row['seconds'])],',','"','');
        }
        fclose($out);
    }
}
