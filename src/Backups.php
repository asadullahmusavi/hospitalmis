<?php
declare(strict_types=1);

final class Backups
{
    private readonly string $folder;

    public function __construct(private readonly Database $db)
    {
        $this->folder=getenv('DENTA_BACKUPS') ?: dirname(__DIR__).'/storage/backups';
    }

    public function files(): array
    {
        $files=[];
        foreach (glob($this->folder.'/*.denta') ?: [] as $path) {
            if (!is_link($path) && is_file($path)) {
                $files[basename($path)]=['date'=>filemtime($path),'size'=>filesize($path)];
            }
        }
        uasort($files,fn($a,$b)=>$b['date']<=>$a['date']);
        return $files;
    }

    private function path(string $name): string
    {
        if (!preg_match('/^[a-zA-Z0-9._-]+\.denta$/D',$name) || !isset($this->files()[$name])) {
            throw new DomainException('Choose an available backup file.');
        }
        return $this->folder.'/'.$name;
    }

    public function download(string $name): void
    {
        $path=$this->path($name);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.$name.'"');
        header('Content-Length: '.filesize($path));
        readfile($path);
    }

    /** Only local schema identifiers enter SQL. Never execute commands from an archive. */
    private function schema(): array
    {
        preg_match_all('/^CREATE TABLE IF NOT EXISTS ([a-z_]+)/m',file_get_contents(__DIR__.'/../database/schema.sql'),$names);
        $schema=[];
        foreach ($names[1] as $name) {
            foreach ($this->db->query("SHOW COLUMNS FROM `$name`") as $column) {
                if (!preg_match('/(STORED|VIRTUAL) GENERATED/i',$column['Extra'])) $schema[$name][]=$column['Field'];
            }
        }
        return $schema;
    }

    public function create(string $passphrase,bool $safety=false): string
    {
        if (!is_dir($this->folder) && !@mkdir($this->folder,0700,true)) throw new DomainException('Cannot create the backup directory.');
        $name=($safety?'safety-':'clinic-').date('Ymd-His-').bin2hex(random_bytes(5)).'.denta';
        $path=$this->folder.'/'.$name;
        $file=@fopen($path.'.tmp','xb');
        if (!$file) throw new DomainException('Cannot write to the backup directory.');
        try {
            $stream=new BackupStream($file,$passphrase,true);
            $schema=$this->schema();
            $stream->push($schema);
            $this->db->query('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $this->db->transaction(function () use ($schema,$stream) {
                foreach ($schema as $table=>$columns) {
                    $fields='`'.implode('`,`',$columns).'`';
                    foreach ($this->db->stream("SELECT $fields FROM `$table`") as $row) {
                        if ($table==='xray_chunks') $row[2]=base64_encode($row[2]);
                        $stream->push($row);
                    }
                    $stream->push([]);
                }
                $stream->push(['complete'],true);
            });
            if (!fflush($file)) throw new DomainException('Backup could not be saved.');
            fclose($file);
            if (!rename($path.'.tmp',$path)) throw new DomainException('Could not finish writing backup.');
            return $name;
        } finally {
            if (is_resource($file)) fclose($file);
            if (is_file($path.'.tmp')) unlink($path.'.tmp');
        }
    }

    private function read($file,string $passphrase,array $schema,bool $apply): void
    {
        rewind($file);
        $stream=new BackupStream($file,$passphrase,false);
        $saved=$stream->pull();
        // The previous release ended at activity_log. Accept this exact earlier layout.
        $legacy=array_slice($schema,0,array_search('activity_log',array_keys($schema),true)+1,true);
        $stockVersion=array_slice($schema,0,array_search('stock_moves',array_keys($schema),true)+1,true);
        $tradeVersion=array_slice($schema,0,array_search('pos_returns',array_keys($schema),true)+1,true);
        if ($saved===$legacy || $saved===$stockVersion || $saved===$tradeVersion) $schema=$saved;
        if ($saved!==$schema) BackupStream::invalid();
        foreach ($schema as $table=>$columns) {
            $fields='`'.implode('`,`',$columns).'`';
            $marks=implode(',',array_fill(0,count($columns),'?'));
            while (($row=$stream->pull())!==[]) {
                if (!array_is_list($row) || count($row)!==count($columns)) BackupStream::invalid();
                if ($table==='xray_chunks') {
                    $row[2]=base64_decode($row[2],true);
                    if ($row[2]===false) BackupStream::invalid();
                }
                if ($table==='employees') $row[array_search('session_key',$columns,true)]=bin2hex(random_bytes(24));
                if ($apply) $this->db->query("INSERT INTO `$table` ($fields) VALUES ($marks)",$row);
            }
        }
        if ($stream->pull(true)!==['complete']) BackupStream::invalid();
    }

    public function recover(string $name,string $passphrase,string $actor,?array $upload=null): string
    {
        if ($upload && ($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
            if ($upload['error']!==UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
                throw new DomainException('Choose a valid .denta file up to 128 MB or use the local backup folder.');
            }
            $path=$upload['tmp_name'];
        } else {
            $path=$this->path($name);
        }
        $file=@fopen($path,'rb');
        if (!$file) throw new DomainException('Cannot open the backup.');
        try {
            $schema=$this->schema();
            $this->read($file,$passphrase,$schema,false);
            $safety=$this->create($passphrase,true);
            $this->db->transaction(function () use ($schema,$file,$passphrase,$actor,$safety) {
                foreach (array_reverse(array_keys($schema)) as $table) $this->db->query("DELETE FROM `$table`");
                $this->read($file,$passphrase,$schema,true);
                if (!$this->db->query("SELECT 1 FROM employees WHERE active=1 AND role_code='admin' LIMIT 1")->fetchColumn()) {
                    throw new DomainException('Restore cancelled because the backup has no active administrator.');
                }
                (new Staff($this->db))->log($actor,"Restored database · Previous data saved as $safety");
            });
            return $safety;
        } finally {
            fclose($file);
        }
    }
}
