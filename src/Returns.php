<?php
declare(strict_types=1);

final class Returns
{
    public function __construct(private readonly Database $db) {}

    public function refund(Input $in,int $actor): int
    {
        return $this->db->transaction(function () use ($in,$actor) {
            $id=$in->id();
            $line=$this->db->query('SELECT * FROM stock_moves WHERE id=? AND sale_id IS NOT NULL AND delta<0 FOR UPDATE',[$id])->fetch();
            $units=$in->id('quantity');
            $returned=$this->db->query('SELECT COALESCE(SUM(units),0) FROM pos_returns WHERE move_id=?',[$id])->fetchColumn();
            if (!$line || $units>-$line['delta']-$returned) throw new DomainException('Return exceeds remaining sold units.');
            $restock=$in->choice('disposition',['Discard','Restock'])==='Restock';
            $this->db->query('INSERT INTO pos_returns(move_id,units,restocked,reason,recorded_by,refund_key) VALUES(?,?,?,?,?,?)',
                [$id,$units,(int)$restock,$in->text('reason',150),$actor,$in->text('key',32)]);
            $refund=$this->db->insertId();
            if ($restock) {
                $updated=$this->db->query('UPDATE stock_lots SET quantity=quantity+? WHERE id=? AND (expires IS NULL OR expires>=CURDATE())',
                    [$units,$line['lot_id']]);
                if (!$updated->rowCount()) throw new DomainException('Expired batches cannot be restocked.');
                $this->db->query('INSERT INTO stock_moves(lot_id,delta,price,reason,recorded_by) VALUES(?,?,0,?,?)',
                    [$line['lot_id'],$units,"Return #$refund · Receipt #".$line['sale_id'],$actor]);
            }
            return $refund;
        });
    }

    public function history(ReportPeriod $period): array
    {
        return $this->db->query('SELECT r.*,m.sale_id,m.price,i.name,l.batch,s.method,u.username
            FROM pos_returns r JOIN stock_moves m ON m.id=r.move_id JOIN sales s ON m.sale_id=s.id
            JOIN stock_lots l ON l.id=m.lot_id JOIN stock_items i ON i.id=l.item_id JOIN users u ON u.id=r.recorded_by
            WHERE r.refunded_at>=? AND r.refunded_at<? ORDER BY r.id DESC',$period->bounds())->fetchAll();
    }
}
