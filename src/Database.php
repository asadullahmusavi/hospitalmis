<?php
declare(strict_types=1);

final class Database
{
    private PDO $db;

    public function __construct()
    {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = (int)(getenv('DB_PORT') ?: 3306);
        $name = getenv("DB_NAME") ?: "denta";
        if (!preg_match("/^[a-zA-Z0-9_]+$/D", $name)) {
            throw new InvalidArgumentException("Invalid database name");
        }
        $this->db = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
            getenv('DB_USER') ?: 'denta', getenv('DB_PASSWORD') ?: '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        $this->db->exec("SET time_zone='+04:30'");
    }

    public function query(string $sql, array $args=[]): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    public function stream(string $sql): Generator
    {
        $this->db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
        try {
            $stmt=$this->query($sql);
            while ($row=$stmt->fetch(PDO::FETCH_NUM)) yield $row;
        } finally {
            if (isset($stmt)) $stmt->closeCursor();
            $this->db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,true);
        }
    }

    public function insertId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    public function transaction(callable $work): mixed
    {
        // Nested services share the outer transaction and propagate failures to its owner.
        if ($this->db->inTransaction()) return $work();
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function install(): void
    {
        $this->db->exec(file_get_contents(__DIR__.'/../database/schema.sql'));
    }

}
