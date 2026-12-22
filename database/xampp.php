<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);

function provision(): void
{
    $file = getenv('DENTA_CONFIG');
    if (!is_file($file)) {
        $dsn = 'mysql:host=127.0.0.1;port='.(int)getenv('DB_PORT').';charset=utf8mb4';
        try {
            $root = new PDO($dsn, 'root', getenv('DENTA_ROOT_PASSWORD') ?: '');
        } catch (PDOException $e) {
            if (in_array($e->errorInfo[1] ?? 0, [1045,1698], true)) exit(2);
            throw $e;
        }
        $actual = realpath($root->query('SELECT @@basedir')->fetchColumn());
        $expected = realpath(getenv('DENTA_MYSQL'));
        if (!$actual || !$expected || strcasecmp($actual, $expected) !== 0) {
            throw new RuntimeException('This port belongs to a different MySQL installation. Check XAMPP my.ini.');
        }
        if ($root->query("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='dentamis_xampp'")->fetchColumn()
            || $root->query("SELECT COUNT(*) FROM mysql.user WHERE User='dentamis_app'")->fetchColumn()) {
            throw new RuntimeException('Existing database or user found. Restore the matching DentaMIS xampp.json file.');
        }
        $keys = ['db'=>bin2hex(random_bytes(24)), 'admin'=>bin2hex(random_bytes(10))];
        if (!file_put_contents($file, json_encode($keys, JSON_THROW_ON_ERROR), LOCK_EX)) {
            throw new RuntimeException('Cannot save local credentials.');
        }
        $root->exec('CREATE DATABASE dentamis_xampp CHARACTER SET utf8mb4');
        $root->exec("CREATE USER 'dentamis_app'@'localhost' IDENTIFIED BY '{$keys['db']}'");
        $root->exec("GRANT ALL PRIVILEGES ON `dentamis\\_xampp`.* TO 'dentamis_app'@'localhost'");
    }
    $settings = json_decode(file_get_contents($file), true, 8, JSON_THROW_ON_ERROR);
    putenv('DB_PASSWORD='.$settings['db']);
    putenv('ADMIN_PASSWORD='.$settings['admin']);
}
try {
    provision();
    require __DIR__.'/setup.php';
    // Show the generated credential only while it is still the current administrator password.
    $hash=$c->query("SELECT u.password_hash FROM users u JOIN employees e ON e.user_id=u.id
        WHERE u.username='admin' AND e.active=1 AND e.role_code='admin'")->fetchColumn();
    if ($hash && password_verify(getenv('ADMIN_PASSWORD'),$hash)) {
        echo 'Login: admin   Password: '.getenv('ADMIN_PASSWORD').PHP_EOL;
    } else {
        echo 'Sign in with your staff username and current password.'.PHP_EOL;
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}
