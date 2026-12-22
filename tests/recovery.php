<?php
declare(strict_types=1);
// Only restores into a separate, freshly provisioned, empty test database.
require __DIR__.'/../src/bootstrap.php';
$target=getenv('DENTA_TEST_RESTORE');
if (getenv('DENTA_TEST')!=='yes' || !$target || $target===getenv('DB_NAME')
    || !preg_match('/^denta_test_restore_[0-9]+$/D',$target) || !getenv('DENTA_BACKUPS')) {
    throw new RuntimeException('Set DENTA_TEST, DENTA_BACKUPS and a disposable DENTA_TEST_RESTORE database.');
}
function expect(bool $ok): void {
    if (!$ok) throw new RuntimeException('Unexpected recovery result');
}
function failed(callable $callback): void {
    try { $callback(); } catch (DomainException|PDOException $e) { return; }
    throw new RuntimeException('Unsafe restore accepted');
}
$source=new Database();
$backup=new Backups($source);
$pass=bin2hex(random_bytes(16));
$file=$backup->create($pass);
$path=getenv('DENTA_BACKUPS').'/'.$file;
$bytes=file_get_contents($path);
expect(!str_contains($bytes,'Nasir Ahmadi') && str_starts_with($bytes,"DENTA1\n"));
$images=$source->query('SELECT * FROM xray_chunks ORDER BY xray_id,part_no')->fetchAll();
expect(count($images)>0);
putenv("DB_NAME=$target");
$db=new Database();
$restore=new Backups($db);
expect((int)$db->query('SELECT COUNT(*) FROM patients')->fetchColumn()===0);
failed(fn()=>$restore->recover($file,'IncorrectPassphrase','test'));
file_put_contents($path,substr($bytes,0,-4));
failed(fn()=>$restore->recover($file,$pass,'test'));
file_put_contents($path,$bytes);
expect((int)$db->query('SELECT COUNT(*) FROM patients')->fetchColumn()===0);
// Inject a test-only failure late in the import. Earlier row replacements must roll back.
$db->query("CREATE TRIGGER block_import BEFORE INSERT ON xray_chunks FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Test interruption'");
try {
    failed(fn()=>$restore->recover($file,$pass,'test'));
    expect((int)$db->query('SELECT COUNT(*) FROM patients')->fetchColumn()===0);
} finally {
    $db->query('DROP TRIGGER block_import');
}
$safety=$restore->recover($file,$pass,'test');
foreach (['patients','appointments','attendance','payments','role_permissions','expenses','prescriptions','payroll_terms','payslips','stock_items','stock_lots','sales','stock_moves','pay_rules','suppliers','purchases','purchase_lines','supplier_payments','pos_returns','studio_entries'] as $table) {
    $sql="SELECT COUNT(*) FROM $table";
    expect($db->query($sql)->fetchColumn()===$source->query($sql)->fetchColumn());
}
expect($images===$db->query('SELECT * FROM xray_chunks ORDER BY xray_id,part_no')->fetchAll());
$restore->recover($safety,$pass,'test');
expect((int)$db->query('SELECT COUNT(*) FROM patients')->fetchColumn()===0);
echo "Wrong passphrase, truncated file, rollback, second database, original X-ray bytes and safety restore passed.\n";
