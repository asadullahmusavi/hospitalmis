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
$visit = $c->appointments->visits("", $patientId)[0]["id"];
reject(fn()=> $c->save('complete',['id'=>$visit,'tooth'=>'21, 47','notes'=>'']+$record,$user));
check($c->appointments->visits('', $patientId)[0]['status'] === 'Booked');
$c->save('complete',['id'=>$visit,'tooth'=>'21, 47']+$record,$user);
$c->patients->save(['teeth'=>[]] + $patient, $user, $patientId);
check($c->patients->find($patientId)['teeth'] === []);
check($c->appointments->visits('', $patientId)[0]['tooth'] === '21, 47');
echo "Admission, edit, FDI validation and treatment history checks passed.\n";

$marked = ['findings'=>['18'=>'Decay', '85'=>'Crown']] + $patient;
$c->patients->save($marked, $user, $patientId);
check($c->patients->find($patientId)['findings'] === [18=>'Decay',85=>'Crown']);
reject(fn()=> $c->patients->save(['findings'=>['18'=>'unknown']] + $patient, $user, $patientId));
check($c->patients->find($patientId)['findings'][18] === 'Decay');
$today = date('Y-m-d');
$proposal = new Input(['service'=>1,'due'=>$today,'estimate'=>2200,'tooth'=>'18, 85']);
$before = $c->billing->totals();
$due = $c->plans->dueCount();
$c->plans->add($patientId, $proposal, $user);
$item = $c->plans->items($patientId)[0]['id'];
check($c->plans->dueCount() === $due+1);
$booking = ['day'=>$today,'time'=>'03:30','patient'=>$patientId,'dentist'=>1,'service'=>1,'item'=>$item];
reject(fn()=> $c->save('book',['patient'=>2]+$booking,$user));
$c->save('book',$booking,$user);
$booked = $c->plans->items($patientId)[0]['appointment_id'];
reject(fn()=> $c->save('book',['time'=>'04:00']+$booking,$user));
reject(fn()=> $c->plans->withdraw($patientId,$item));
check($c->plans->dueCount() === $due);
$c->save('cancel',['id'=>$booked],$user);
check($c->plans->dueCount() === $due+1);
$c->save('book',$booking,$user);
$booked = $c->plans->items($patientId)[0]['appointment_id'];
check(in_array('03:30', $c->appointments->busyTimes(new Input(['dentist'=>2]+$booking)), true));
check(in_array('03:30', $c->appointments->busyTimes(new Input(['patient'=>1]+$booking)), true));
check(!in_array('03:30', $c->appointments->busyTimes(new Input(['except'=>$booked]+$booking)), true));
$shift = ['id'=>$booked,'time'=>'04:00']+$booking;
$c->save('reschedule',$shift,$user);
check($c->plans->items($patientId)[0]['starts_at'] === "$today 04:00:00");
reject(fn()=> $c->queue->advance($booked, true));
$c->queue->advance($booked, false);
reject(fn()=> $c->queue->advance($booked, false));
reject(fn()=> $c->save('reschedule',['time'=>'04:30']+$shift,$user));
$c->queue->advance($booked, true);
reject(fn()=> $c->queue->advance($booked, true));
check($c->billing->totals() === $before);
$c->save('complete',['id'=>$booked,'tooth'=>'18']+$record,$user);
check($c->plans->items($patientId)[0]['status'] === 'Completed');
check($c->billing->totals()['billed']-$before['billed'] === 1500);
$c->plans->add($patientId, $proposal, $user);
$pending = array_values(array_filter($c->plans->items($patientId),fn($row)=>$row['status']==='Planned'));
$c->plans->withdraw($patientId,$pending[0]['id']);
check($c->plans->dueCount() === $due);
echo "Findings, planning, follow-ups, booking links, rescheduling and queue checks passed.\n";
