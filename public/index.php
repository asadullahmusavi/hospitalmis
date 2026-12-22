<?php
require __DIR__.'/../src/Clinic.php';
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict','use_strict_mode'=>true]);
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('Cache-Control: no-store');
function h($x){return htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');}
function money($x){return number_format($x).' AFN';}
function csrf(){echo '<input type="hidden" name="token" value="'.h($_SESSION['token']).'">';}
function action($name,$id=0){
    csrf();
    echo '<input type="hidden" name="action" value="'.h($name).'"><input type="hidden" name="id" value="'.(int)$id.'">';
}
function go($path){header('Location: '.$path,true,303);exit;}
$_SESSION['token']??=bin2hex(random_bytes(32));
$db=new Database();
$c=new Clinic($db);
$today=date('Y-m-d');
$day=Clinic::validDate($_GET['day']??'')?$_GET['day']:$today;
$pages=['home'=>'Overview','schedule'=>'Appointments','patients'=>'Patients','billing'=>'Billing','clinic'=>'Clinic setup'];
$page=isset($pages[$_GET['p']??''])?$_GET['p']:'home';
$pid=$page==='patients'?(int)($_GET['id']??0):0;
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals($_SESSION['token'],$_POST['token']??'')) {http_response_code(403);exit('Refresh and try again.');}
    $task=$_POST['action']??'';
    try {
        if ($task==='login') {
            $_SESSION['user']=$c->authenticate(trim($_POST['username']),$_POST['password']);
            session_regenerate_id(true);
            unset($_SESSION['token']);
            go('/');
        }
        if (!isset($_SESSION['user'])) go('/');
        if ($task==='logout') {session_destroy();go('/');}
        $c->save($task,$_POST,$_SESSION['user']);
        $_SESSION['flash']='Changes saved.';
        if ($task==='book') go('/?p=schedule&day='.urlencode($_POST['day']));
        if ($task==='patient' && !$pid) go('/?p=patients');
        go('/?'.$_SERVER['QUERY_STRING']);
    } catch (DomainException $e) {
        $error=$e->getMessage();
    } catch (PDOException $e) {
        $error=$e->getCode()==='23000' ? 'Check your selection. The patient or dentist may already be booked, or the service already exists.' : 'Unable to save. Check the fields and try again.';
    }
}
$logo='<div class="brand"><svg viewBox="0 0 40 40"><path d="M20 7C8 0 2 10 7 21c3 6 2 15 7 15 4 0 2-13 6-13s2 13 6 13c5 0 4-9 7-15C38 10 32 0 20 7Z" fill="white"/><path d="M20 10v9m-4.5-4.5h9" stroke="#087b73" stroke-width="3"/></svg>Denta <small>MIS</small></div>';
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Denta MIS · <?=h($pages[$page])?></title><link rel="stylesheet" href="/style.css"><script defer src="/app.js"></script></head>
<body>
<?php if (!isset($_SESSION['user'])): ?>
<main class="login"><?=$logo?><form method="post" class="panel stack"><?php action('login')?>
<h1>Clinic sign in</h1><span>Kabul · Afghanistan</span>
<?php if ($error): ?><div class="error"><?=h($error)?></div><?php endif ?>
<label>Username<input name="username" required autocomplete="username"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password"></label>
<button>Sign in</button></form></main></body></html>
<?php exit; endif;
$patients=$db->query('SELECT * FROM patients ORDER BY id DESC')->fetchAll(PDO::FETCH_UNIQUE);
$dentists=$db->query('SELECT * FROM dentists ORDER BY name')->fetchAll();
$services=$db->query('SELECT * FROM services ORDER BY name')->fetchAll();
$person=$patients[$pid]??null;
if (!$person) $pid=0;
$icons=['M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z','M3 5h18v16H3z M7 3v4m10-4v4M3 10h18M7 15h4','M3 21v-3a5 5 0 015-5h4a5 5 0 015 5v3M14 7a4 4 0 11-8 0 4 4 0 018 0M17 5q5 3 0 6m1 3q4 1 4 6','M2 5h20v14H2zM2 10h20M6 15h4','M4 21V4h16v17M2 21h20M12 7v6m-3-3h6m-5 11v-5h4v5'];
?>
<aside><?=$logo?><nav>
<?php foreach ($pages as $key=>$title): ?>
<a class="<?=$key===$page?'active':''?>" href="?p=<?=$key?>"><svg viewBox="0 0 24 24"><path d="<?=array_shift($icons)?>"/></svg><?=$title?></a>
<?php endforeach ?>
</nav><footer><b>Clinic admin</b><small>Kabul, Afghanistan</small>
<form method="post"><?php action('logout')?><button class="link">Sign out</button></form></footer></aside>
<main>
<header><div><small><?=date('l, j F Y')?> · Kabul</small><h1><?=h($person['name']??$pages[$page])?></h1></div>
<div class="row"><button class="secondary" data-open="patient"><?=$person?'Edit patient':'+ Add patient'?></button>
<button data-open="book">+ Book appointment</button></div></header>
<?php if ($error): ?><p class="error" role="alert"><?=h($error)?></p><?php endif ?>
<?php if (isset($_SESSION['flash'])): ?><p class="ok"><?=$_SESSION['flash']?></p><?php unset($_SESSION['flash']);endif ?>
<?php if ($page==='home'):
$visits=$c->visits($today);
$stats=$db->query("SELECT (SELECT COALESCE(SUM(fee),0) FROM treatments) billed,COALESCE(SUM(amount),0) paid,COALESCE(SUM(IF(paid_at>=CURDATE(),amount,0)),0) collected FROM payments")->fetch();
$counts=array_count_values(array_column($visits,'status'));
$week=$db->query("SELECT DATE(starts_at),COUNT(*) FROM appointments WHERE starts_at>=CURDATE()-INTERVAL 6 DAY AND starts_at<CURDATE()+INTERVAL 1 DAY AND status!='Cancelled' GROUP BY DATE(starts_at)")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<section class="cards">
<?php foreach (['Patients'=>count($patients),'Visits today'=>count($visits)-($counts['Cancelled']??0),'Collected today'=>money($stats['collected']),'Outstanding'=>money($stats['billed']-$stats['paid'])] as $label=>$value): ?>
<article class="panel"><small><?=$label?></small><strong><?=$value?></strong></article>
<?php endforeach ?></section>
<section class="split"><div class="panel"><div class="row"><h2>Appointment volume</h2><small>Last 7 days</small></div><div class="chart">
<?php for($i=6;$i>=0;$i--): $date=strtotime("-$i days");$n=$week[date('Y-m-d',$date)]??0; ?>
<div><?=$n?><i style="height:<?=max(2,78*$n/max(1,...array_values($week?:[0])))?>px"></i><?=date('D',$date)?></div>
<?php endfor ?></div></div>
<div class="panel"><h2>Today's schedule</h2>
<?php foreach (['Booked','Completed','Cancelled'] as $state): ?>
<div class="line"><span class="badge <?=$state?>"><?=$state?></span><b><?=$counts[$state]??0?></b></div>
<?php endforeach ?></div></section>
<?php elseif ($page==='schedule'): $visits=$c->visits($day); ?>
<form class="row panel"><input type="hidden" name="p" value="schedule"><input aria-label="Appointment date" name="day" type="date" value="<?=$day?>" required><button>View date</button><a href="?p=schedule">Today</a></form>
<?php elseif ($person): $visits=$c->visits('',$pid); ?>
<section class="panel"><a href="?p=patients">← All patients</a><p>#<?=$pid?> · <?=h($person['phone'])?> · <?=h($person['city'])?> · Born <?=h($person['dob'])?></p>
<b>Allergies</b> <?=h($person['allergies']?:'Unknown')?></section>
<?php elseif ($page==='billing'): $visits=$c->visits('',0,true); ?>
<?php elseif ($page==='patients'): ?>
<section class="panel"><div class="row"><h2>Patient directory</h2><input type="search" placeholder="Search name, phone or city" aria-label="Search patients"></div>
<div class="scroll"><table><thead><tr><th>Patient</th><th>Phone</th><th>Birth date</th><th>City</th></tr></thead><tbody>
<?php foreach ($patients as $id=>$p): ?><tr><td><a href="?p=patients&id=<?=$id?>"><?=h($p['name'])?></a> <small>#<?=$id?></small></td><td><?=h($p['phone'])?></td><td><?=$p['dob']?></td><td><?=h($p['city'])?></td></tr><?php endforeach ?>
</tbody></table></div><?php if (!$patients): ?><p>Add your first patient to start booking.</p><?php endif ?></section>
<?php else: ?>
<section class="split">
<?php foreach (['dentist'=>['Dentists',$dentists,'specialty'],'service'=>['Services',$services,'price']] as $key=>[$label,$rows,$field]): ?>
<div class="panel"><h2><?=$label?></h2>
<?php foreach($rows as $r): ?><div class="line"><b><?=h($r['name'])?></b><?=h($field==='price'?money($r[$field]):$r[$field])?></div><?php endforeach ?>
<form method="post" class="stack"><?php action($key)?><label>Name<input name="name" maxlength="100" required></label>
<label><?=$field==='price'?'Price (AFN)':'Specialty'?><input name="<?=$field?>" <?=$field==='price'?'type="number" min="0"':'maxlength="80"'?> required></label><button>Add <?=$key?></button></form></div>
<?php endforeach ?></section>
<?php endif ?>
<?php if (isset($visits)): require __DIR__.'/../src/visits.php'; endif ?>
<dialog id="patient"><form class="stack" method="post"><?php action('patient',$pid)?>
<h2><?=$person?'Edit patient':'Register patient'?></h2>
<?php foreach (['name'=>'Full name','phone'=>'Afghan mobile','dob'=>'Date of birth','city'=>'City / district','allergies'=>'Allergies (optional)'] as $key=>$label): ?>
<label><?=$label?><input name="<?=$key?>" value="<?=h($person[$key]??'')?>" maxlength="<?= ['city'=>80,'allergies'=>250][$key]??100?>" <?=$key==='dob'?'type="date" max="'.$today.'"':($key==='phone'?'type="tel" placeholder="07XX XXX XXX"':'')?> <?=$key==='allergies'?'':'required'?>></label>
<?php endforeach ?><button>Save patient</button></form></dialog>
<dialog id="book"><h2>Book appointment</h2>
<?php if (!$patients || !$dentists || !$services): ?><p>Add a patient and configure dentists and services in <a href="?p=clinic">Clinic setup</a> first.</p>
<?php else: ?><form class="stack" method="post"><?php action('book')?>
<label>Patient<select name="patient" required><option value="">Choose patient</option>
<?php foreach($patients as $id=>$p): ?><option value="<?=$id?>" <?=$pid===$id?'selected':''?>><?=h($p['name'])?> · #<?=$id?></option><?php endforeach ?></select></label>
<?php foreach (['dentist'=>$dentists,'service'=>$services] as $key=>$items): ?>
<label><?=ucfirst($key)?><select required name="<?=$key?>"><option value="">Choose <?=$key?></option>
<?php foreach ($items as $item): ?><option value="<?=$item['id']?>"><?=h($item['name'])?> <?=isset($item['price'])?money($item['price']):''?></option><?php endforeach ?></select></label>
<?php endforeach ?>
<label>Date<input type="date" name="day" value="<?=$day?>" required></label>
<label>Start time · 30 minutes, Kabul<input type="time" step="1800" name="time" value="09:00" required></label>
<button>Book appointment</button></form><?php endif ?></dialog>
</main></body></html>
