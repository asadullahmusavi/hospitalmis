<?php
// Run on a disposable demo database only.
require __DIR__.'/../src/Clinic.php';
if (getenv('DENTA_TEST') !== 'yes') exit("Set DENTA_TEST=yes on an isolated demo instance.\n");
$db=new Database();
$c=new Clinic($db);
$user=$c->authenticate('admin',getenv('ADMIN_PASSWORD'));
function reject(callable $task): void {
    try { $task(); }
    catch (DomainException $e) {return;}
    catch (PDOException $e) {
        if ($e->getCode()==='23000') return;
        throw $e;
    }
    throw new RuntimeException('Invalid operation accepted');
}
function check(bool $valid): void {
    if (!$valid) throw new RuntimeException('Unexpected data');
}
$slot=['patient'=>'1','dentist'=>'1','service'=>'1','day'=>'2020-01-05','time'=>'09:00'];
reject(fn()=> $c->save('book',['time'=>'09:10']+$slot,$user));
$c->save('book',$slot,$user);
$id=$db->query('SELECT LAST_INSERT_ID()')->fetchColumn();
reject(fn()=> $c->save('book',['patient'=>'2']+$slot,$user));
reject(fn()=> $c->save('book',['dentist'=>'2']+$slot,$user));
$c->save('cancel',['id'=>$id],$user);
$c->save('book',$slot,$user);
$id=$db->query('SELECT LAST_INSERT_ID()')->fetchColumn();
$record=['id'=>$id,'fee'=>'1500','notes'=>'Test'];
reject(fn()=> $c->save('complete',['tooth'=>'90']+$record,$user));
$c->save('complete',$record,$user);
reject(fn()=> $c->save('complete',$record,$user));
$bill=$db->query('SELECT id FROM treatments WHERE appointment_id=?',[$id])->fetchColumn();
$payment=['id'=>$bill,'method'=>'Cash'];
$c->save('pay',['amount'=>'900']+$payment,$user);
reject(fn()=> $c->save('pay',['amount'=>'601']+$payment,$user));
$c->save('pay',['amount'=>'600']+$payment,$user);
check((int)$db->query('SELECT SUM(amount) FROM payments WHERE treatment_id=?',[$bill])->fetchColumn()===1500);
echo "Booking, cancellation, rollback, completion and payment checks passed.\n";
