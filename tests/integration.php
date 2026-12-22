<?php
// Run on a disposable demo database only.
require __DIR__.'/../src/bootstrap.php';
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

$patient = [
    'name'=>'Demo نوری', 'phone'=>'+93 700 000 000', 'city'=>'Kabul',
    'dob'=>'2005-02-01', 'concern'=>'Review both arches', 'allergies'=>'Unknown',
    'teeth'=>['18','21','47','51','85','18']
];
$patientId = $c->patients->save($patient, $user);
$saved = $c->patients->find($patientId);
check($saved['teeth'] === ['18','21','47','51','85']);
check($saved['concern'] === $patient['concern']);
check($saved['phone'] === '0700000000');
foreach (['10','19','56','86','00','-1','1.1','11a'] as $bad) {
    reject(fn()=> $c->patients->save(['name'=>'Invalid','teeth'=>[$bad]] + $patient, $user, $patientId));
}
check($c->patients->find($patientId) === $saved);
$c->save('book', ['patient'=>$patientId, 'time'=>'11:30'] + $slot, $user);
$visit = $db->insertId();
reject(fn()=> $c->save('complete',['id'=>$visit,'tooth'=>'21, 47','notes'=>'']+$record,$user));
check($c->appointments->visits('', $patientId)[0]['status'] === 'Booked');
$c->save('complete',['id'=>$visit,'tooth'=>'21, 47']+$record,$user);
$c->patients->save(['teeth'=>[]] + $patient, $user, $patientId);
check($c->patients->find($patientId)['teeth'] === []);
check($c->appointments->visits('', $patientId)[0]['tooth'] === '21, 47');
echo "Admission, edit, FDI validation and treatment history checks passed.\n";
