<?php
declare(strict_types=1);

/** Authenticated, bounded records so a database containing X-rays need not fit in memory. */
final class BackupStream
{
    private const MAGIC = "DENTA1\n";
    private string $state;

    public function __construct(private $file,string $passphrase,bool $write)
    {
        if (!extension_loaded('sodium')) throw new DomainException('Enable the sodium extension in XAMPP PHP and restart.');
        if (strlen(trim($passphrase))<12 || strlen($passphrase)>256) throw new DomainException('Use a backup passphrase of 12 to 256 bytes.');
        if (!$write && fgets($file,10)!==self::MAGIC) self::invalid();
        $salt=$write ? random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES) : $this->bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
        $key=sodium_crypto_pwhash(SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES,$passphrase,$salt,
            SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE,SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
        if ($write) {
            [$this->state,$header]=sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
            $this->save(self::MAGIC.$salt.$header);
        } else {
            $header=$this->bytes(SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            $this->state=sodium_crypto_secretstream_xchacha20poly1305_init_pull($header,$key);
        }
        sodium_memzero($key);
    }

    public static function invalid(): never
    {
        throw new DomainException('Check the passphrase and backup. The file may be incomplete or from another version.');
    }

    private function bytes(int $length): string
    {
        if ($length<1 || $length>1048576) self::invalid();
        $data=fread($this->file,$length);
        if ($data===false || strlen($data)!==$length) self::invalid();
        return $data;
    }

    private function save(string $data): void
    {
        if (fwrite($this->file,$data)!==strlen($data)) throw new DomainException('Could not write backup. Check free disk space.');
    }

    public function push(array $row,bool $last=false): void
    {
        $tag=$last ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
        $data=sodium_crypto_secretstream_xchacha20poly1305_push($this->state,json_encode($row,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),'',$tag);
        $this->save(pack('N',strlen($data)).$data);
    }

    public function pull(bool $last=false): array
    {
        $data=$this->bytes(unpack('N',$this->bytes(4))[1]);
        $pair=sodium_crypto_secretstream_xchacha20poly1305_pull($this->state,$data);
        if (!$pair || ($pair[1]===SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL)!==$last) self::invalid();
        if ($last && fread($this->file,1)!=='') self::invalid();
        $row=json_decode($pair[0],true,8);
        if (!is_array($row)) self::invalid();
        return $row;
    }
}
