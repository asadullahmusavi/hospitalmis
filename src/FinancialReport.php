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
             SELECT DATE(r.refunded_at), 'spent', 'POS refunds', SUM(r.units*m.price)
             FROM pos_returns r JOIN stock_moves m ON m.id=r.move_id
             WHERE r.refunded_at>=? AND r.refunded_at<? GROUP BY DATE(r.refunded_at)
             UNION ALL
             SELECT spent_on, 'spent', category, SUM(amount)
             FROM expenses WHERE spent_on>=? AND spent_on<? AND voided_at IS NULL GROUP BY spent_on,category
             UNION ALL
             SELECT DATE(a.starts_at), 'billed', s.name, SUM(t.fee)
             FROM treatments t JOIN appointments a ON a.id=t.appointment_id
             JOIN services s ON s.id=a.service_id
             WHERE a.starts_at>=? AND a.starts_at<? GROUP BY DATE(a.starts_at),s.name
             ORDER BY day_key",
            array_merge($period->bounds(),$period->bounds(), $period->bounds(), $period->bounds(), $period->bounds())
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
        $retail=$this->retail($period);
        $aging=$this->payables($period->end);
        $receivables=$this->receivables($period->bounds()[1]);
        return compact('totals', 'groups', 'daily','retail','aging','receivables');
    }

    // Treatment fees follow visit dates. Exclude cash collected after the cutoff.
    private function receivables(string $until): array
    {
        $rows=$this->db->query('SELECT DATEDIFF(?,a.starts_at)-1 age_days,
            t.fee-COALESCE(x.collected,0) outstanding FROM treatments t
            JOIN appointments a ON a.id=t.appointment_id
            LEFT JOIN (SELECT treatment_id,SUM(amount) collected FROM payments WHERE paid_at<?
              GROUP BY treatment_id) x ON x.treatment_id=t.id
            WHERE a.starts_at<? AND t.fee>COALESCE(x.collected,0)',[$until,$until,$until]);
        $balances=['0–30 days'=>0,'31–60 days'=>0,'61–90 days'=>0,'91+ days'=>0];
        foreach ($rows as $row) {
            $age=(int)$row['age_days'];
            $key=match(true) {
                $age<=30=>'0–30 days', $age<=60=>'31–60 days', $age<=90=>'61–90 days', default=>'91+ days'
            };
            $balances[$key]+=(int)$row['outstanding'];
        }
        return $balances;
    }

    /** Reconstruct balances at the end of the selected day, ignoring later installments. */
    private function payables(string $end): array
    {
        $buckets=['Not overdue'=>0,'1–30 days'=>0,'31–60 days'=>0,'61+ days'=>0];
        $open=$this->db->query('SELECT DATEDIFF(?,p.due_on) age_days,p.total-COALESCE(a.paid,0) balance
            FROM purchases p LEFT JOIN (SELECT purchase_id,SUM(e.amount) paid FROM supplier_payments x
            JOIN expenses e ON e.id=x.expense_id WHERE e.spent_on<=? GROUP BY purchase_id) a ON a.purchase_id=p.id
            WHERE p.received_on<=?',[$end,$end,$end]);
        foreach ($open as $invoice) {
            $age=$invoice['age_days'];
            $bucket=match(true) {
                $age<=0=>'Not overdue', $age<=30=>'1–30 days', $age<=60=>'31–60 days', default=>'61+ days'
            };
            $buckets[$bucket]+=(int)$invoice['balance'];
        }
        return $buckets;
    }

    private function retail(ReportPeriod $period): array
    {
        // Discarded returns reverse revenue only. Restocked units also reverse their original cost.
        return $this->db->query("SELECT sku,name,SUM(gross) gross,SUM(refund) refunds,SUM(cost) cost,
            SUM(gross-refund-cost) margin FROM (
              SELECT i.sku,i.name,-m.delta*m.price gross,0 refund,-m.delta*l.cost cost
              FROM sales s JOIN stock_moves m ON s.id=m.sale_id
              JOIN stock_lots l ON m.lot_id=l.id JOIN stock_items i ON l.item_id=i.id
              WHERE s.sold_at>=? AND s.sold_at<?
              UNION ALL
              SELECT i.sku,i.name,0,r.units*m.price,-CAST(r.units AS SIGNED)*r.restocked*CAST(l.cost AS SIGNED)
              FROM pos_returns r JOIN stock_moves m ON r.move_id=m.id
              JOIN stock_lots l ON m.lot_id=l.id JOIN stock_items i ON l.item_id=i.id
              WHERE r.refunded_at>=? AND r.refunded_at<?
            ) movements GROUP BY sku,name ORDER BY margin DESC,sku",
            [...$period->bounds(),...$period->bounds()])->fetchAll();
    }

    public function comparison(ReportPeriod $period): array
    {
        $start=new DateTimeImmutable($period->start);
        $days=$start->diff(new DateTimeImmutable($period->end))->days+1;
        $from=$start->modify("-$days days")->format('Y-m-d');
        if (!Input::validDate($from)) return [];
        $previous=new ReportPeriod($from,$start->modify('-1 day')->format('Y-m-d'));
        return ['period'=>$previous,'totals'=>$this->summarize($previous)['totals']];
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
        fputcsv($out, ['Date','Billed AFN','Collected AFN','Outflows including refunds AFN','Net cash AFN'], ',', '"', '');
        foreach ($summary['daily'] + ['Total'=>$summary['totals']] as $date=>$row) {
            fputcsv($out, [$date,$row['billed'],$row['received'],$row['spent'],$row['received']-$row['spent']], ',', '"', '');
        }
        fputcsv($out,['Retail SKU','Gross AFN','Refunds AFN','Cost AFN','Margin AFN'],',','"','');
        foreach ($summary['retail'] as $item) {
            fputcsv($out,["'".$item['sku'],$item['gross'],$item['refunds'],$item['cost'],$item['margin']],',','"','');
        }
        fputcsv($out,['Supplier balances as of '.$period->end,'Outstanding AFN'],',','"','');
        foreach ($summary['aging'] as $bucket=>$balance) {
            fputcsv($out,[$bucket,$balance],',','"','');
        }
        fputcsv($out,['Unpaid treatment fees by visit age as of '.$period->end,'Outstanding AFN'],',','"','');
        foreach ($summary['receivables'] as $bucket=>$balance) {
            fputcsv($out,[$bucket,$balance],',','"','');
        }
        fclose($out);
    }
}
