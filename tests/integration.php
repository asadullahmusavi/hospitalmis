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

$rxInput = new Input(['issued'=>$today, 'dentist'=>1, 'notes'=>'Test prescription']);
$medicine = ['medication'=>'Example A', 'dose'=>'Test', 'directions'=>'Example only', 'duration'=>'Test'];
$second = ['medication'=>'Example B'] + $medicine;
$rx = $c->prescriptions;
reject(fn() => $rx->issue($patientId, $user, $rxInput, []));
reject(fn() => $rx->issue($patientId, $user, $rxInput, array_fill(0, 13, $medicine)));
reject(fn() => $rx->issue($patientId, $user, $rxInput, [$medicine, ['dose'=>''] + $second]));
check($rx->history($patientId) === []);
$rxId = $rx->issue($patientId, $user, $rxInput, [$medicine, $second]);
check(array_column($rx->history($patientId)[$rxId]['lines'], 'medication') === ['Example A', 'Example B']);
$c->patients->save(['name'=>'New name'] + $marked, $user, $patientId);
check($rx->history($patientId)[$rxId]['patient_name'] === $patient['name']);
reject(fn() => $rx->issue($patientId, $user, new Input(['issued'=>'2000-01-01','dentist'=>1]), [$medicine]));
$reason = new Input(['id'=>$rxId, 'reason'=>'Test correction']);
reject(fn() => $rx->void(1, $user, $reason));
reject(fn() => $rx->void($patientId, $user, new Input(['id'=>$rxId])));
$rx->void($patientId, $user, $reason);
check($rx->history($patientId)[$rxId]['void_reason'] === 'Test correction');
reject(fn() => $rx->void($patientId, $user, $reason));
reject(fn() => $c->images->upload($patientId, $user, new Input([]),
    ['tmp_name'=>__FILE__, 'error'=>UPLOAD_ERR_OK]));
check($c->images->history($patientId) === []);
echo "Prescription rollback, line order, patient scoping, voiding and invalid upload checks passed.\n";

reject(fn() => new ReportPeriod('2023-02-29','2023-03-01'));
reject(fn() => new ReportPeriod('2023-03-02','2023-03-01'));
$range = new ReportPeriod('2020-01-05', '2020-01-06');
$expenses = $c->expenses;
$expense = ['spent'=>'2020-01-06', 'payee'=>'Demo laboratory', 'category'=>'Laboratory', 'method'=>'Transfer', 'amount'=>350];
foreach ([['amount'=>0], ['amount'=>-5], ['category'=>'Invalid'], ['spent'=>'2999-01-01']] as $bad) {
    reject(fn() => $expenses->record(new Input($bad + $expense), $user));
}
$expenses->record(new Input($expense), $user);
$duplicate = $expenses->record(new Input($expense), $user);
$correction = new Input(['id'=>$duplicate,'reason'=>'Duplicate']);
$expenses->void($correction, $user);
reject(fn() => $expenses->void($correction, $user));
check(count($expenses->ledger($range)) === 2);
check($expenses->ledger(new ReportPeriod('2020-01-05', '2020-01-05')) === []);
// Two visits at 1,500 AFN on Jan 5. Only the first was paid, in two installments.
$db->query("UPDATE payments SET paid_at='2020-01-06 23:59:59' WHERE treatment_id=?", [$bill]);
$report = $c->reports->summarize($range);
check($report['totals'] === ['received'=>1500, 'spent'=>350, 'billed'=>3000, 'net'=>1150]);
check($report['groups']['received'] === ['Cash'=>1500]);
check($report['groups']['spent'] === ['Laboratory'=>350]);
check($report['daily']['2020-01-05']['received'] === 0 && $report['daily']['2020-01-06']['billed'] === 0);
$trend = $c->reports->trend(new ReportPeriod('2020-01-01', '2020-12-31'), $report['daily']);
check(count($trend) <= 12 && array_sum(array_column($trend,'received')) === 1500);
check(array_sum(array_column($trend,'spent')) === 350);
echo "Date bounds, expense corrections, partial payments, cash flow and chart checks passed.\n";

[$adminId,$adminKey]=$c->staff->authenticate('admin',getenv('ADMIN_PASSWORD'));
$admin=$c->staff->identity($adminId,$adminKey);
check($admin->can('backups') && $admin->page('roles'));
$create=['username'=>'front.desk','full_name'=>'Demo Receptionist','role'=>'receptionist','active'=>'1',
    'new_password'=>'ExamplePassword123'];
reject(fn()=>$c->staff->save($admin,['id'=>$adminId,'active'=>'0']+$create));
reject(fn()=>$c->staff->save($admin,['role'=>'dentist']+$create));
$employee=$c->staff->save($admin,$create);
reject(fn()=>$c->staff->save($admin,$create));
[, $key]=$c->staff->authenticate($create['username'],$create['new_password']);
$front=$c->staff->identity($employee,$key);
check($front->allowsAction('book') && !$front->allowsAction('complete') && !$front->page('roles'));
check(!$front->page('reports') && !$front->can('rx') && !$front->can('xrays'));
$before=$c->patients->find($patientId);
$c->patients->save(['allergies'=>'replace','teeth'=>['32']]+$patient,$employee,$patientId,false);
$after=$c->patients->find($patientId);
check($before['allergies']===$after['allergies'] && $before['findings']===$after['findings']);
$rights=$c->staff->permissions();
reject(fn()=>$c->staff->changePermissions(['accountant'=>['backups']]+$rights,'admin'));
reject(fn()=>$c->staff->changePermissions(['receptionist'=>['rx']]+$rights,'admin'));
check($rights===$c->staff->permissions());
$rights['receptionist'][]='reports';
$c->staff->changePermissions($rights,'admin');
$c->staff->provision();
check($c->staff->identity($employee,$key)->page('reports'));
$c->staff->changePermissions(Access::DEFAULTS,'admin');
$c->attendance->punch($employee,false);
reject(fn()=>$c->attendance->punch($employee,false));
$c->attendance->punch($employee,true);
reject(fn()=>$c->attendance->punch($employee,true));
$correction=['employee'=>$employee,'work_day'=>'2020-02-20','status'=>'Present',
    'start_time'=>'08:15','end_time'=>'16:30','reason'=>'Test correction'];
reject(fn()=>$c->attendance->adjust($admin,new Input(['start_time'=>'17:00']+$correction)));
reject(fn()=>$c->attendance->adjust($admin,new Input(['work_day'=>'2099-01-01']+$correction)));
$c->attendance->adjust($admin,new Input($correction));
$worked=$c->attendance->month('2020-02-01',$employee);
check(count($worked)===1 && Attendance::hours((int)$worked[0]['seconds'])==='8h 15m');
check($c->attendance->month('2020-02-01',$adminId)===[]);
$c->staff->changePassword($front,$create['new_password'],'ChangedPassword123');
check($c->staff->identity($employee,$key)===null);
reject(fn()=>$c->staff->authenticate($create['username'],$create['new_password']));
[, $key]=$c->staff->authenticate($create['username'],'ChangedPassword123');
$c->staff->save($admin,['id'=>$employee,'active'=>'0','new_password'=>'']+$create);
check($c->staff->identity($employee,$key)===null);
reject(fn()=>$c->staff->authenticate($create['username'],'ChangedPassword123'));
echo "Permissions, admin protection, attendance, password rotation and session revocation passed.\n";

check(!$front->page('payroll') && !$front->page('inventory') && !$front->page('pos'));
$doctor=$c->staff->save($admin,[
    'username'=>'test.dentist','role'=>'dentist','dentist'=>1,'full_name'=>'Demo Dentist'
]+$create);
$c->attendance->adjust($admin,new Input([
    'employee'=>$doctor,'work_day'=>'2020-01-05','start_time'=>'08:00','end_time'=>'16:00'
]+$correction));
$terms=['id'=>$doctor,'month'=>'2020-01','salary'=>20000,'hours_target'=>160,'bonus'=>100,'deduction'=>50,'rate'=>'12.50'];
reject(fn()=>$c->payroll->configure(new Input(['id'=>$adminId]+$terms),$user));
$c->payroll->configure(new Input($terms),$user);
$preview=$c->payroll->register('2020-01-01')[$doctor];
check($preview['earned']===1000 && $preview['commission']===188 && $preview['net']===1238);
$pay=['id'=>$doctor,'month'=>'2020-01','expected'=>1238,'method'=>'Cash'];
reject(fn()=>$c->payroll->pay(new Input(['expected'=>1237]+$pay),$user));
$c->payroll->pay(new Input($pay),$user);
reject(fn()=>$c->payroll->pay(new Input($pay),$user));
reject(fn()=>$c->payroll->configure(new Input($terms),$user));
$paid=$c->payroll->register('2020-01-01')[$doctor];
check($paid['state']==='Paid' && $paid['net']===1238);
reject(fn()=>$expenses->void(new Input(['id'=>$paid['expense_id'],'reason'=>'Test correction']),$user));
echo "Attendance proration, commission rounding, stale totals and duplicate pay protection passed.\n";

$stock=$c->inventory;
$item=$stock->add(new Input(['sku'=>'TEST','name'=>'Demo','category'=>'Retail','unit'=>'Box','price'=>100,'minimum'=>2]));
foreach ([-1,30,5] as $days) {
    $stock->receive(new Input(['id'=>$item,'batch'=>'Lot '.$days,'expires'=>date('Y-m-d',strtotime("$days days")),
        'cost'=>20,'quantity'=>3,'reason'=>'Fixture']),$user);
}
$checkout=fn($amount)=>new Input(['method'=>'Cash','receipt_key'=>bin2hex(random_bytes(16)),'expected'=>$amount]);
$cart=$checkout(400);
reject(fn()=>$stock->sell($checkout(399),[$item=>4],$user));
reject(fn()=>$stock->sell($checkout(800),[$item=>4,"+$item"=>4],$user));
$stock->sell($cart,[$item=>4],$user);
$repeat=$checkout(100);
$stock->sell($repeat,[$item=>1],$user);
reject(fn()=>$stock->sell($repeat,[$item=>1],$user));
$today=date('Y-m-d');
$cash=$c->reports->summarize(new ReportPeriod($today,$today));
check($cash['groups']['received']['POS · Cash']===500 && $cash['groups']['spent']['Payroll']===1238);
reject(fn()=>$stock->sell($checkout(300),[$item=>3],$user));
check(array_map('intval',$db->query('SELECT quantity FROM stock_lots WHERE item_id=? ORDER BY id',[$item])->fetchAll(PDO::FETCH_COLUMN))===[3,1,0]);
echo "Expiry exclusion, earliest expiry allocation and overselling protection passed.\n";

check(!$front->page('purchases') && !$front->allowsAction('refund'));
$rules=['id'=>$adminId,'month'=>'2020-03','hours_target'=>16,'salary'=>1600,'rate'=>'0',
    'bonus'=>0,'deduction'=>20,'leave_limit'=>1,'leave_hours'=>8,'overtime_percent'=>150];
$c->payroll->configure(new Input($rules),$user);
$dayEntry=function($day,$status) use ($c,$admin,$adminId) {
    $c->attendance->adjust($admin,new Input(['employee'=>$adminId,'work_day'=>"2020-03-$day",'status'=>$status,
        'start_time'=>'08:00','end_time'=>'18:00','reason'=>'Pay test']));
};
$row=fn()=>$c->payroll->register('2020-03-01')[$adminId];
$dayEntry('01','Leave');
$dayEntry('02','Leave');
check($row()['withheld']===800 && $row()['net']===780);
$dayEntry('03','Present');
check($row()['credited']===21600 && $row()['overtime']===0);
$dayEntry('04','Present');
check($row()['overtime']===600 && $row()['net']===2180);
$c->payroll->pay(new Input(['expected'=>2180,'method'=>'Cash']+$rules),$user);
$dayEntry('01','Absent');
check((int)$row()['leave_days']===2 && $row()['net']===2180);
echo "Leave caps, short hours, overtime and pay snapshot passed.\n";

$buy=$c->purchasing;
$buy->saveSupplier(new Input(['name'=>'Test Dental Supply','phone'=>'0700000000']));
$vendor=$buy->suppliers()[0]['id'];
$bill=new Input(['supplier'=>$vendor,'invoice'=>'DS-100','received'=>$today,'due'=>$today,'expected'=>120]);
$batch=['id'=>$item,'quantity'=>3,'cost'=>20,'batch'=>'DS-1'];
reject(fn()=>$buy->receive($bill,[$batch,$batch],$user));
check(!$buy->invoices());
$purchase=$buy->receive($bill,[$batch,['batch'=>'DS-2']+$batch],$user);
$payment=['id'=>$purchase,'amount'=>70,'method'=>'Cash','key'=>'test'];
$buy->settle(new Input($payment),$user);
$posted=$buy->payments()[$purchase][0];
reject(fn()=>$expenses->void(new Input(['id'=>$posted['id'],'reason'=>'Test']),$user));
check($c->reports->summarize(new ReportPeriod($today,$today))['aging']['Not overdue']===50);
reject(fn()=>$buy->settle(new Input(['amount'=>10]+$payment),$user));
reject(fn()=>$buy->settle(new Input(['key'=>'another']+$payment),$user));
check((int)$buy->invoices()[0]['balance']===50 && count($buy->details()[$purchase])===2);
$move=$db->query('SELECT * FROM stock_moves WHERE delta=-3 AND sale_id IS NOT NULL')->fetch();
$refund=['id'=>$move['id'],'quantity'=>1,'reason'=>'Test return','key'=>'r1','disposition'=>'Restock'];
$c->returns->refund(new Input($refund),$user);
reject(fn()=>$c->returns->refund(new Input($refund),$user));
reject(fn()=>$c->returns->refund(new Input(['quantity'=>3,'key'=>'r2']+$refund),$user));
$c->returns->refund(new Input(['disposition'=>'Discard','key'=>'r2']+$refund),$user);
check((int)$db->query('SELECT quantity FROM stock_lots WHERE id=?',[$move['lot_id']])->fetchColumn()===1);
$cash=$c->reports->summarize(new ReportPeriod($today,$today));
check((int)$cash['retail'][0]['margin']===220 && $cash['groups']['spent']['POS refunds']===200);
check(count($c->returns->history(new ReportPeriod($today,$today)))===2);
$db->query("UPDATE sales SET sold_at='2019-12-01 12:00:00'");
$db->query("UPDATE purchases SET received_on='2019-12-01',due_on='2019-12-20'");
$history=$c->reports->summarize(new ReportPeriod('2019-12-01','2019-12-31'));
check($history['aging']['1–30 days']===120 && (int)$history['retail'][0]['margin']===400);
$todayReport=$c->reports->summarize(new ReportPeriod($today,$today));
check((int)$todayReport['retail'][0]['margin']===-180 && $todayReport['aging']['61+ days']===50);
echo "Supplier invoice rollback, installments, partial returns, disposal and margin passed.\n";

$activity=$c->dashboard->activity(true);
check(count($activity)===14 && array_key_last($activity)===date('Y-m-d'));
foreach ($activity as [$visits,$completed]) check($visits>=$completed && $completed>=0);
$receipts=$c->dashboard->activity(false);
check($receipts[$today][0]===(int)$db->query('SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE(paid_at)=CURDATE()')->fetchColumn());
check($front->page('studio'));
echo "Dashboard date boundaries, visit totals and receipt isolation passed.\n";

$case=['model'=>'implant','patient'=>$patientId,'teeth'=>['11','62','11'],'request_key'=>bin2hex(random_bytes(16)),
    'service'=>'1','due'=>$today,'estimate'=>'1000','notes'=>'Demo studio plan'];
check(!$front->allowsAction('studio-plan') && $admin->allowsAction('studio-plan'));
reject(fn()=>$c->studio->assign($patientId,['patient'=>1]+$case,$user));
reject(fn()=>$c->studio->assign($patientId,['teeth'=>[]]+$case,$user));
reject(fn()=>$c->studio->assign($patientId,['teeth'=>['19']]+$case,$user));
reject(fn()=>$c->studio->assign($patientId,['model'=>'bad']+$case,$user));
$original=$c->patients->find($patientId);
$planId=$c->studio->assign($patientId,$case,$user);
$records=$c->studio->history($patientId);
check((int)$records[0]['id']===$planId && $records[0]['teeth']==='11, 62' && $records[0]['model']==='implant');
reject(fn()=>$c->studio->assign($patientId,$case,$user));
check($records===$c->studio->history($patientId) && $original===$c->patients->find($patientId));
$c->plans->withdraw($patientId,$planId);
check($c->studio->history($patientId)[0]['status']==='Withdrawn');
echo "Studio access, patient scope, mixed teeth, duplicate rollback and history passed.\n";

$endDay=$c->reports->summarize(new ReportPeriod('2020-01-05','2020-01-05'));
$afterDay=$c->reports->summarize(new ReportPeriod('2020-01-06','2020-01-06'));
check($endDay['receivables']['0–30 days']-$afterDay['receivables']['0–30 days']===1500);
check(FinanceDashboard::cumulative([['received'=>0,'spent'=>150],['received'=>120,'spent'=>0]])['end']===-30);
check(FinanceDashboard::share([])['groups']===[]);
echo "Historical receivables, negative cash trends and empty breakdowns passed.\n";
