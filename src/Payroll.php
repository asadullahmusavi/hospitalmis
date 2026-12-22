<?php
declare(strict_types=1);

final class Payroll
{
    public function __construct(private readonly Database $db) {}

    public static function month(string $value): string
    {
        if (!Input::validDate($value.'-01') || $value>date('Y-m')) {
            throw new DomainException('Select this month or an earlier month.');
        }
        return $value.'-01';
    }

    public function configure(Input $input,int $actor): void
    {
        $month=self::month($input->text('month'));
        $id=$input->id();
        $hours=$input->amount('hours_target');
        $rate=$input->text('rate');
        if ($hours<1 || $hours>744 || !preg_match('/^\d{1,3}(\.\d{1,2})?$/D',$rate) || (float)$rate>100) {
            throw new DomainException('Use 1–744 scheduled hours and a commission of 0–100%.');
        }
        $this->db->transaction(function () use ($id,$month,$hours,$rate,$input,$actor) {
            $this->lock($id,$month);
            $dentist=$this->db->query('SELECT dentist_id FROM employees WHERE user_id=?',[$id])->fetchColumn();
            if (!$dentist && (float)$rate>0) throw new DomainException('Commission requires a linked dentist.');
            $rules=[];
            foreach (['overtime_percent'=>300,'leave_hours'=>24,'leave_limit'=>31] as $key=>$limit) {
                $value=$input->text($key,3,true)==='' ? 0 : $input->amount($key);
                if ($value>$limit) throw new DomainException('Check overtime and leave limits.');
                $rules[]=$value;
            }
            $values=[$input->amount('salary'),$hours,(int)round((float)$rate*100),
                $input->amount('bonus'),$input->amount('deduction'),$dentist?:null];
            $this->db->query('DELETE FROM payroll_terms WHERE employee_id=? AND pay_month=?',[$id,$month]);
            $this->db->query('INSERT INTO payroll_terms VALUES(?,?,?,?,?,?,?,?)',[$id,$month,...$values]);
            $this->db->query('INSERT INTO pay_rules VALUES(?,?,?,?,?,NULL)',[$id,$month,...$rules]);
            $this->db->query("INSERT INTO activity_log(actor,summary) SELECT username,? FROM users WHERE id=?",
                ["Updated pay terms for employee #$id · $month",$actor]);
        });
    }

    private function lock(int $id,string $month): void
    {
        if (!$this->db->query('SELECT user_id FROM employees WHERE user_id=? FOR UPDATE',[$id])->fetchColumn()
            || $this->db->query('SELECT 1 FROM payslips WHERE employee_id=? AND pay_month=? FOR UPDATE',[$id,$month])->fetchColumn()) {
            throw new DomainException('Payroll is already paid or employee unavailable.');
        }
    }

    public function register(string $month): array
    {
        $end=date('Y-m-d',strtotime($month.' +1 month'));
        $rows=$this->db->query("SELECT e.user_id,e.full_name,e.role_code,e.dentist_id linked,
            t.*,s.expense_id,s.worked,s.collections,s.earned,s.commission,x.spent_on,x.method,x.payee,
            a.seconds_worked,a.open_shifts,c.received,r.overtime_percent,r.leave_hours,r.leave_limit,
            COALESCE(r.frozen_days,IF(s.expense_id IS NULL,a.leave_days,0),0) leave_days
            FROM employees e LEFT JOIN payroll_terms t ON t.employee_id=e.user_id AND t.pay_month=?
            LEFT JOIN pay_rules r ON r.employee_id=t.employee_id AND r.pay_month=t.pay_month
            LEFT JOIN payslips s ON s.employee_id=t.employee_id AND s.pay_month=t.pay_month
            LEFT JOIN expenses x ON x.id=s.expense_id
            LEFT JOIN (SELECT employee_id,SUM(TIME_TO_SEC(TIMEDIFF(clock_out,clock_in))) seconds_worked,
                SUM(status='Leave') leave_days,SUM(status='Present' AND clock_out IS NULL) open_shifts
                FROM attendance WHERE work_day>=? AND work_day<? GROUP BY employee_id) a ON a.employee_id=e.user_id
            LEFT JOIN (SELECT v.dentist_id,SUM(p.amount) received FROM payments p JOIN treatments b ON b.id=p.treatment_id
                JOIN appointments v ON v.id=b.appointment_id WHERE p.paid_at>=? AND p.paid_at<? GROUP BY v.dentist_id) c
                ON c.dentist_id=COALESCE(t.dentist_id,e.dentist_id)
            WHERE e.active=1 OR t.employee_id IS NOT NULL OR a.employee_id IS NOT NULL ORDER BY e.full_name",
            [$month,$month,$end,$month,$end]);
        $result=[];
        foreach ($rows as $r) {
            $r['worked']??=(int)$r['seconds_worked'];
            $r['collections']??=(int)$r['received'];
            $target=($r['hours_target']??176)*3600;
            // Leave fills scheduled time only. Overtime requires actual work beyond target.
            $r['credited']=min(max(0,$target-$r['worked']),min($r['leave_days'],(int)$r['leave_limit'])*(int)$r['leave_hours']*3600);
            $r['short']=max(0,$target-$r['worked']-$r['credited']);
            $r['extra']=max(0,$r['worked']-$target);
            $r['earned']??=intdiv((int)$r['salary']*($target-$r['short'])+intdiv($target,2),$target);
            $r['withheld']=(int)$r['salary']-$r['earned'];
            $r['overtime']=intdiv((int)$r['salary']*$r['extra']*(int)$r['overtime_percent']+50*$target,100*$target);
            $r['commission']??=intdiv($r['collections']*(int)$r['rate']+5000,10000);
            $r['net']=$r['earned']+$r['overtime']+$r['commission']+$r['bonus']-$r['deduction'];
            $r['state']=$r['expense_id']?'Paid':(!$r['pay_month']?'Setup':($r['open_shifts']?'Open shifts':($r['net']<=0?'Review':'Pending')));
            $result[$r['user_id']]=$r;
        }
        return $result;
    }

    public function pay(Input $input,int $actor): void
    {
        $id=$input->id();
        $month=self::month($input->text('month'));
        $this->db->transaction(function () use ($id,$month,$actor,$input) {
            $this->lock($id,$month);
            $r=$this->register($month)[$id]??null;
            if (!$r || $month>=date('Y-m-01') || $r['state']!=='Pending' || $r['net']!==$input->amount('expected')) {
                throw new DomainException('Refresh and review payroll. Pay only a closed month with completed shifts and a positive balance.');
            }
            $expense=(new Expenses($this->db))->record(new Input([
                'spent'=>date('Y-m-d'),'category'=>'Payroll','amount'=>$r['net'],'method'=>$input->text('method'),
                'payee'=>$r['full_name'],'description'=>'Payroll '.substr($month,0,7)." · Employee #$id"
            ]),$actor);
            $this->db->query('UPDATE pay_rules SET frozen_days=? WHERE employee_id=? AND pay_month=?',
                [$r['leave_days'],$id,$month]);
            $this->db->query('INSERT INTO payslips VALUES(?,?,?,?,?,?,?)',
                [$id,$month,$expense,$r['worked'],$r['collections'],$r['earned'],$r['commission']]);
        });
    }
}
