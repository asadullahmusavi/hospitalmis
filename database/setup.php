<?php
require __DIR__.'/../src/bootstrap.php';
$c = new Database();
$c->install();
$c->transaction(function() use ($c) {
    if ($c->query('SELECT COUNT(*) FROM users')->fetchColumn()) return;
    $password = getenv('ADMIN_PASSWORD');
    if (strlen((string)$password)<12) throw new RuntimeException('Set ADMIN_PASSWORD (12+ characters).');
    $c->query("INSERT INTO users(username,password_hash) VALUES('admin',?)",[password_hash($password,PASSWORD_DEFAULT)]);
    $admin=$c->query('SELECT LAST_INSERT_ID()')->fetchColumn();
    foreach (['Consultation'=>400,'Scaling'=>1500,'Composite filling'=>1800,'Root canal'=>5000,'Extraction'=>1000,'Crown'=>6500] as $name=>$price) {
        $c->query('INSERT INTO services(name,price) VALUES(?,?)',[$name,$price]);
    }
    if (getenv('DEMO_DATA')==='0') return;
    foreach ([['Dr. Laila Azimi','General dentistry'],['Dr. Farid Noori','Endodontics'],['Dr. Maryam Sediqi','Restorative dentistry']] as $row) {
        $c->query('INSERT INTO dentists(name,specialty) VALUES(?,?)',$row);
    }
    $names=['Nasir Ahmadi','Shabnam Safi','Omid Rahimi','Zahra Karimi','Haroon Niazi','Roya Azad','Tamim Habibi','Sahar Amiri','Milad Popal','فریده نوری','Zia Akbari','Nargis Mohseni'];
    foreach ($names as $i=>$name) {
        $c->query('INSERT INTO patients(name,phone,dob,city) VALUES(?,?,?,?)',
            [$name,sprintf('070000%04d',$i+1),sprintf('%d-%02d-12',1984+2*$i,$i+1),['Kabul','Kabul','Herat','Bamyan','Ghazni'][$i%5]]);
    }
    $ids=fn($table)=>$c->query("SELECT id FROM $table ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
    $patients=$ids('patients');
    $dentists=$ids('dentists');
    $services=$ids('services');
    foreach ([4,7,3,6,5,8,7,4] as $k=>$count) {
        $day=date('Y-m-d',strtotime(($k-6).' days'));
        for ($i=0;$i<$count;$i++) {
            $service=$services[($k+$i)%6];
            $start=$day.sprintf(' %02d:%02d:00',8+$i,($i%2)*30);
            $c->query('INSERT INTO appointments(patient_id,dentist_id,service_id,starts_at) VALUES(?,?,?,?)',
                [$patients[($k+$i)%12],$dentists[$i%3],$service,$start]);
            $visit=$c->query('SELECT LAST_INSERT_ID()')->fetchColumn();
            if ($k>=6) continue;
            $fee=$c->query('SELECT price FROM services WHERE id=?',[$service])->fetchColumn();
            $c->query("UPDATE appointments SET status='Completed' WHERE id=?",[$visit]);
            $c->query('INSERT INTO treatments(appointment_id,notes,fee,recorded_by) VALUES(?,?,?,?)',
                [$visit,'Demo visit. Follow-up discussed.',$fee,$admin]);
            $c->query("INSERT INTO payments(treatment_id,amount,method,received_by,paid_at) VALUES(LAST_INSERT_ID(),?,'Cash',?,?)",
                [$i===0?$fee/2:$fee,$admin,$start]);
        }
    }
});

(new Staff($c))->provision();
