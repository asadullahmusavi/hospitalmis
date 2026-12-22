<?php
declare(strict_types=1);

final class Inventory
{
    public function __construct(private readonly Database $db) {}

    public function add(Input $i): int
    {
        $this->db->query('INSERT INTO stock_items(sku,name,category,unit,reorder_level,price) VALUES(?,?,?,?,?,?)',
            [$i->text('sku',40),$i->text('name'),$i->text('category',50),$i->text('unit',30),
             $i->amount('minimum'),$i->amount('price')]);
        return $this->db->insertId();
    }

    public function receive(Input $i,int $actor): int
    {
        $expiry=$i->text('expires',10,true);
        if ($expiry && !Input::validDate($expiry)) throw new DomainException('Check the expiration date.');
        return $this->db->transaction(function () use ($i,$actor,$expiry) {
            $qty=$i->id('quantity');
            $this->db->query('INSERT INTO stock_lots(item_id,batch,expires,cost,quantity) VALUES(?,?,?,?,?)',
                [$i->id(),$i->text('batch',50),$expiry?:null,$i->amount('cost'),$qty]);
            $lot=$this->db->insertId();
            $this->move($lot,$qty,$actor,$i->text('reason',150));
            return $lot;
        });
    }

    private function move(int $lot,int $delta,int $actor,string $reason,?int $sale=null,int $price=0): void
    {
        $this->db->query('INSERT INTO stock_moves(lot_id,delta,recorded_by,reason,sale_id,price) VALUES(?,?,?,?,?,?)',
            [$lot,$delta,$actor,$reason,$sale,$price]);
    }

    public function issue(Input $i,int $actor): void
    {
        $this->db->transaction(function () use ($i,$actor) {
            $qty=$i->id('quantity');
            $lot=$i->id();
            $updated=$this->db->query('UPDATE stock_lots SET quantity=quantity-? WHERE id=? AND quantity>=?',[$qty,$lot,$qty]);
            if (!$updated->rowCount()) throw new DomainException('Not enough units in this batch.');
            $this->move($lot,-$qty,$actor,$i->text('reason',150));
        });
    }

    public function sell(Input $i,array $cart,int $actor): int
    {
        $key=$i->text('receipt_key',32);
        if (!preg_match('/^[a-f0-9]{32}$/D',$key) || !$cart || count($cart)>100) throw new DomainException('Check the cart.');
        ksort($cart,SORT_NUMERIC);
        return $this->db->transaction(function () use ($i,$key,$cart,$actor) {
            $total=0;
            $lines=[];
            foreach ($cart as $item=>$quantity) {
                if ($quantity==='0' || $quantity==='') continue;
                // Only canonical numeric keys may identify a product once in this cart.
                if (!is_int($item)) throw new DomainException('Invalid product in cart.');
                $request=new Input(['item'=>$item,'quantity'=>$quantity]);
                $need=$request->id('quantity');
                $price=(int)$this->db->query('SELECT price FROM stock_items WHERE id=? FOR UPDATE',[$request->id('item')])->fetchColumn();
                if (!$price || $need>intdiv(99999999-$total,$price)) throw new DomainException('Invalid sale price or quantity.');
                $total+=$price*$need;
                // Earliest expiration first. Undated stock follows dated batches.
                $lots=$this->db->query('SELECT id,quantity FROM stock_lots WHERE item_id=? AND quantity>0
                    AND (expires IS NULL OR expires>=CURDATE()) ORDER BY expires IS NULL,expires,id FOR UPDATE',[$item]);
                foreach ($lots as $lot) {
                    $take=min($lot['quantity'],$need);
                    $lines[]=[$lot['id'],$take,$price];
                    $need-=$take;
                    if (!$need) break;
                }
                if ($need) throw new DomainException('Insufficient usable stock. Refresh the cart.');
            }
            if (!$total || $total!==$i->amount('expected')) throw new DomainException('Check the cart total before payment.');
            $this->db->query('INSERT INTO sales(receipt_key,amount,method,cashier) VALUES(?,?,?,?)',
                [$key,$total,$i->choice('method',Expenses::METHODS),$actor]);
            $sale=$this->db->insertId();
            foreach ($lines as [$lot,$take,$price]) {
                $this->db->query('UPDATE stock_lots SET quantity=quantity-? WHERE id=?',[$take,$lot]);
                $this->move($lot,-$take,$actor,'Retail sale',$sale,$price);
            }
            return $sale;
        });
    }

    public function items(): array
    {
        return $this->db->query('SELECT i.*,COALESCE(q.available,0) available,COALESCE(q.worth,0) worth FROM stock_items i
            LEFT JOIN (SELECT item_id,SUM(quantity) available,SUM(quantity*cost) worth FROM stock_lots
            WHERE expires IS NULL OR expires>=CURDATE() GROUP BY item_id) q ON q.item_id=i.id ORDER BY i.name')->fetchAll();
    }

    public function lots(): array
    {
        return $this->db->query('SELECT l.*,i.name,i.sku,i.unit,DATEDIFF(l.expires,CURDATE()) days_left
            FROM stock_lots l JOIN stock_items i ON i.id=l.item_id WHERE quantity>0 ORDER BY expires IS NULL,expires,l.id')->fetchAll();
    }

    public function movements(ReportPeriod $period,bool $retail): array
    {
        $filter=$retail?' AND m.sale_id IS NOT NULL':'';
        return $this->db->query("SELECT m.*,(SELECT COALESCE(SUM(units),0) FROM pos_returns WHERE move_id=m.id) returned,i.name,i.sku,i.unit,l.batch,s.amount,s.method,u.username
            FROM stock_moves m JOIN stock_lots l ON l.id=m.lot_id JOIN stock_items i ON i.id=l.item_id
            JOIN users u ON u.id=m.recorded_by LEFT JOIN sales s ON s.id=m.sale_id
            WHERE m.moved_at>=? AND m.moved_at<? $filter ORDER BY m.id DESC",$period->bounds())->fetchAll();
    }

    public function examples(int $actor): void
    {
        $this->db->transaction(function () use ($actor) {
            if ($this->items()) throw new DomainException('Samples require an empty inventory.');
            foreach ([
                ['Nitrile gloves M','PPE','box',480,0,12,5],['Surgical masks','PPE','box',160,0,3,5],
                ['Cotton rolls','Consumables','bag',90,0,14,4],['Composite A2','Restorative','syringe',920,0,6,3],
                ['Bonding agent','Restorative','bottle',1350,0,2,2],['Sterilization pouches','Hygiene','pack',240,0,7,3],
                ['Soft toothbrush','Home care','piece',45,90,35,10],['Mint dental floss','Home care','roll',65,120,20,5],
                ['Interdental brushes','Home care','pack',110,200,18,4],['Travel dental kit','Home care','kit',170,320,8,3],
                ['Tongue cleaner','Home care','piece',50,100,16,5],['Sensitive toothpaste','Home care','tube',140,250,12,5],
                ['Orthodontic wax','Orthodontics','pack',65,130,10,3],['Retainer case','Orthodontics','piece',80,150,3,4],
                ['Mouth mirror','Instruments','piece',230,0,9,4],['Impression material','Prosthetics','bag',690,0,5,2]
            ] as $k=>[$name,$category,$unit,$cost,$price,$quantity,$minimum]) {
                $sku='DM-'.(101+$k);
                $id=$this->add(new Input(compact('sku','name','category','unit','price','minimum')));
                $expiry=date('Y-m-d',strtotime($k===2?'-4 days':($k===4?'+15 days':'+12 months')));
                $this->receive(new Input(['id'=>$id,'batch'=>'DEMO-'.$k,'quantity'=>$quantity,'expires'=>$expiry,
                    'cost'=>$cost,'reason'=>'Sample opening balance']),$actor);
            }
        });
    }
}
