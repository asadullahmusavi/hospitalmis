<?php
declare(strict_types=1);

final class Purchasing
{
    public function __construct(private readonly Database $db) {}

    public function saveSupplier(Input $in): void
    {
        $fields=[$in->text('name'),$in->text('phone',40),$in->text('address',150,true)];
        $id=$in->text('id',10,true);
        if ($id!=='' && $id!=='0') {
            $this->db->query('UPDATE suppliers SET name=?,phone=?,address=?,active=? WHERE id=?',
                [...$fields,$in->choice('active',['1','0']),$in->id()]);
        } else {
            $this->db->query('INSERT INTO suppliers(name,phone,address) VALUES(?,?,?)',$fields);
        }
    }

    public function receive(Input $in,array $rows,int $actor): int
    {
        if (!$rows || count($rows)>50) throw new DomainException('Include 1 to 50 batches.');
        $date=$in->pastOrToday('received');
        $due=$in->text('due');
        if (!Input::validDate($due) || $due<$date) throw new DomainException('Due date must follow or equal receipt date.');
        $total=0;
        foreach ($rows as $row) {
            if (!is_array($row)) throw new DomainException('Check purchase lines.');
            $line=new Input($row);
            $cost=$line->amount('cost');
            if (!$cost || $line->id('quantity')>intdiv(99999999-$total,$cost)) throw new DomainException('Check unit costs and quantities.');
            $total+=$cost*$line->id('quantity');
        }
        if ($total!==$in->amount('expected')) throw new DomainException('Review invoice total.');
        return $this->db->transaction(function () use ($in,$rows,$date,$due,$total,$actor) {
            $supplier=$in->id('supplier');
            if (!$this->db->query('SELECT id FROM suppliers WHERE active=1 AND id=? FOR UPDATE',[$supplier])->fetchColumn()) {
                throw new DomainException('Select an active supplier.');
            }
            $this->db->query('INSERT INTO purchases(supplier_id,invoice,received_on,due_on,total,recorded_by) VALUES(?,?,?,?,?,?)',
                [$supplier,$in->text('invoice',50),$date,$due,$total,$actor]);
            $id=$this->db->insertId();
            $stock=new Inventory($this->db);
            foreach ($rows as $row) {
                $lot=$stock->receive(new Input(['reason'=>"Purchase #$id"]+$row),$actor);
                $this->db->query('INSERT INTO purchase_lines VALUES(?,?,?)',[$lot,$id,$row['quantity']]);
            }
            return $id;
        });
    }

    public function settle(Input $in,int $actor): void
    {
        $this->db->transaction(function () use ($in,$actor) {
            $id=$in->id();
            $bill=$this->db->query('SELECT p.*,s.name FROM purchases p JOIN suppliers s ON s.id=p.supplier_id WHERE p.id=? FOR UPDATE',[$id])->fetch();
            $paid=$this->db->query('SELECT COALESCE(SUM(e.amount),0) FROM supplier_payments a JOIN expenses e ON e.id=a.expense_id WHERE a.purchase_id=?',[$id])->fetchColumn();
            if (!$bill || $in->amount('amount')>$bill['total']-$paid) throw new DomainException('Check the outstanding invoice balance.');
            $expense=(new Expenses($this->db))->record(new Input([
                'spent'=>date('Y-m-d'),'payee'=>$bill['name'],'category'=>'Dental supplies','amount'=>$in->amount('amount'),
                'method'=>$in->text('method'),'description'=>"Purchase #$id · ".$bill['invoice']
            ]),$actor);
            $this->db->query('INSERT INTO supplier_payments VALUES(?,?,?)',[$expense,$id,$in->text('key',32)]);
        });
    }

    public function suppliers(): array
    {
        return $this->db->query('SELECT * FROM suppliers ORDER BY active DESC,name')->fetchAll();
    }

    public function invoices(): array
    {
        return $this->db->query("SELECT p.*,s.name,p.total-COALESCE(a.paid,0) balance
            FROM purchases p JOIN suppliers s ON s.id=p.supplier_id
            LEFT JOIN (SELECT purchase_id,SUM(amount) paid FROM supplier_payments JOIN expenses ON expenses.id=expense_id GROUP BY purchase_id) a
            ON a.purchase_id=p.id ORDER BY p.received_on DESC,p.id DESC")->fetchAll();
    }

    public function payments(): array
    {
        $result=[];
        foreach ($this->db->query('SELECT a.purchase_id,e.id,e.method,e.amount,e.spent_on FROM supplier_payments a
            JOIN expenses e ON e.id=a.expense_id ORDER BY e.id') as $payment) {
            $result[$payment['purchase_id']][]=$payment;
        }
        return $result;
    }

    public function details(): array
    {
        $result=[];
        foreach ($this->db->query('SELECT p.purchase_id,i.name,l.batch,l.cost,p.units FROM purchase_lines p
            JOIN stock_lots l ON l.id=p.lot_id JOIN stock_items i ON i.id=l.item_id ORDER BY l.id') as $line) {
            $result[$line['purchase_id']][]=$line;
        }
        return $result;
    }
}
