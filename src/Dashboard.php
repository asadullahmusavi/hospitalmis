<?php
declare(strict_types=1);

final class Dashboard
{
    public function __construct(private readonly Database $db) {}

    /** Use the same Kabul date boundaries on both sides of the chart. */
    public function activity(bool $appointments): array
    {
        $sql=$appointments
            ? "SELECT DATE(starts_at) day_key,COUNT(*) volume,SUM(status='Completed') completed FROM appointments
               WHERE starts_at>=CURDATE()-INTERVAL 13 DAY AND starts_at<CURDATE()+INTERVAL 1 DAY
               AND status!='Cancelled' GROUP BY DATE(starts_at)"
            : "SELECT DATE(paid_at) day_key,SUM(amount) volume,0 completed FROM payments
               WHERE paid_at>=CURDATE()-INTERVAL 13 DAY AND paid_at<CURDATE()+INTERVAL 1 DAY GROUP BY DATE(paid_at)";
        $data=[];
        for ($day=13;$day>=0;$day--) {
            $data[date('Y-m-d',strtotime("-$day days"))]=[0,0];
        }
        foreach ($this->db->query($sql) as $row) {
            $data[$row['day_key']]=[(int)$row['volume'],(int)$row['completed']];
        }
        return $data;
    }
}
