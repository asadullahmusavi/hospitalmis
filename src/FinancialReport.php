<?php
declare(strict_types=1);

/** Payment date, expense date and service date are independent accounting events. */
final class FinancialReport
{
    public function __construct(private readonly Database $db) {}

    public function summarize(ReportPeriod $period): array
    {
        $events = $this->db->query(
            "SELECT DATE(paid_at) day_key, 'received' kind, method label, SUM(amount) total
             FROM payments WHERE paid_at>=? AND paid_at<? GROUP BY DATE(paid_at),method
             UNION ALL
             SELECT DATE(sold_at), 'received', CONCAT('POS · ',method), SUM(amount)
             FROM sales WHERE sold_at>=? AND sold_at<? GROUP BY DATE(sold_at),method
             UNION ALL
             SELECT spent_on, 'spent', category, SUM(amount)
             FROM expenses WHERE spent_on>=? AND spent_on<? AND voided_at IS NULL GROUP BY spent_on,category
             UNION ALL
             SELECT DATE(a.starts_at), 'billed', s.name, SUM(t.fee)
             FROM treatments t JOIN appointments a ON a.id=t.appointment_id
             JOIN services s ON s.id=a.service_id
             WHERE a.starts_at>=? AND a.starts_at<? GROUP BY DATE(a.starts_at),s.name
             ORDER BY day_key",
            array_merge($period->bounds(), $period->bounds(), $period->bounds(), $period->bounds())
        );

        $daily = [];
        $empty = ['received'=>0, 'spent'=>0, 'billed'=>0];
        $totals = $empty;
        $groups = array_fill_keys(array_keys($empty), []);
        foreach ($events as $event) {
            $key = $event['kind'];
            $label = $event['label'];
            $day = $event['day_key'];
            $amount = (int) $event['total'];
            $daily[$day] ??= $empty;
            $daily[$day][$key] += $amount;
            $totals[$key] += $amount;
            $groups[$key][$label] = ($groups[$key][$label] ?? 0) + $amount;
        }
        foreach ($groups as $key => $values) {
            arsort($groups[$key]);
        }
        $totals['net'] = $totals['received'] - $totals['spent'];
        return compact('totals', 'groups', 'daily');
    }

    /** Up to 12 equal-width time buckets including dates without transactions. */
    public function trend(ReportPeriod $period, array $daily): array
    {
        $start = new DateTimeImmutable($period->start);
        $days = 1 + $start->diff(new DateTimeImmutable($period->end))->days;
        $width = (int)ceil($days / 12);
        $series = [];
        for ($i = 0; $i < $days; $i += $width) {
            $from = $start->modify("+$i days");
            $until = min($i + $width, $days) - 1;
            $series[] = [
                'from'=>$from->format('Y-m-d'), 'to'=>$start->modify("+$until days")->format('Y-m-d'),
                'received'=>0, 'spent'=>0
            ];
        }
        foreach ($daily as $date => $amounts) {
            $index = intdiv($start->diff(new DateTimeImmutable($date))->days, $width);
            $series[$index]['received'] += $amounts['received'];
            $series[$index]['spent'] += $amounts['spent'];
        }
        return $series;
    }

    public function export(ReportPeriod $period, array $summary): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header("Content-Disposition: attachment; filename=clinic-{$period->start}-{$period->end}.csv");
        $out = fopen('php://output', 'wb');
        fputcsv($out, ['Date','Billed AFN','Collected AFN','Expenses AFN','Net cash AFN'], ',', '"', '');
        foreach ($summary['daily'] + ['Total'=>$summary['totals']] as $date=>$row) {
            fputcsv($out, [$date,$row['billed'],$row['received'],$row['spent'],$row['received']-$row['spent']], ',', '"', '');
        }
        fclose($out);
    }
}
