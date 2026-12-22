<?php
declare(strict_types=1);

final class Staff
{
    public function __construct(private readonly Database $db) {}

    public function provision(): void
    {
        $this->db->transaction(function () {
            foreach (Access::DEFAULTS as $role=>$permissions) {
                if ($this->db->query('SELECT code FROM roles WHERE code=?',[$role])->fetchColumn()) continue;
                $this->db->query('INSERT INTO roles VALUES(?)',[$role]);
                $this->grant($role,$permissions);
            }
            // Before staff management the only supported account was the clinic administrator.
            if (!$this->db->query('SELECT 1 FROM employees LIMIT 1')->fetchColumn()) {
                $this->db->query("INSERT INTO employees(user_id,full_name,role_code,session_key)
                    SELECT id,'Clinic Admin','admin',? FROM users
                    WHERE username='admin' OR (SELECT COUNT(*) FROM users)=1", [self::key()]);
            }
        });
    }

    private static function key(): string
    {
        return bin2hex(random_bytes(24));
    }

    private function grant(string $role, array $permissions): void
    {
        foreach ($permissions as $permission) {
            $this->db->query('INSERT INTO role_permissions VALUES(?,?)',[$role,$permission]);
        }
    }

    public function permissions(): array
    {
        $map = array_fill_keys(array_keys(Access::ROLES),[]);
        foreach ($this->db->query('SELECT * FROM role_permissions ORDER BY role_code,permission') as $r) {
            $map[$r['role_code']][] = $r['permission'];
        }
        return $map;
    }

    public function changePermissions(array $values, string $actor): void
    {
        $valid = array_merge(...array_values(Access::GROUPS));
        $this->db->transaction(function () use ($values,$valid,$actor) {
            foreach (['dentist','receptionist','accountant'] as $role) {
                $list = $values[$role] ?? [];
                if (!is_array($list)) throw new DomainException('Invalid permission list.');
                foreach ($list as $permission) {
                    if (!is_string($permission) || !isset($valid[$permission])) {
                        throw new DomainException('Invalid permission.');
                    }
                    $parent = Access::DEPENDS[$permission] ?? null;
                    if ($parent && !in_array($parent,$list,true)) {
                        throw new DomainException($valid[$permission].' requires access to '.$valid[$parent].'.');
                    }
                }
                $this->db->query('DELETE FROM role_permissions WHERE role_code=?',[$role]);
                $this->grant($role,array_unique($list));
            }
            $this->log($actor,'Changed role permissions');
        });
    }

    public function authenticate(string $username, string $password): array
    {
        $row = $this->db->query('SELECT u.id,u.password_hash,e.session_key FROM users u
            JOIN employees e ON e.user_id=u.id WHERE u.username=? AND e.active=1',[$username])->fetch();
        if (!$row || !password_verify($password,$row['password_hash'])) {
            throw new DomainException('Incorrect username or password, or account disabled.');
        }
        $this->db->query('UPDATE employees SET last_login=NOW() WHERE user_id=?',[$row['id']]);
        return [(int)$row['id'],$row['session_key']];
    }

    public function identity(int $id, string $key): ?Access
    {
        $person = $this->db->query('SELECT e.*,u.username FROM employees e
            JOIN users u ON u.id=e.user_id WHERE user_id=? AND active=1',[$id])->fetch();
        if (!$person || !hash_equals($person['session_key'],$key)) return null;
        unset($person['session_key']);
        $grants = $this->db->query('SELECT permission FROM role_permissions WHERE role_code=?',
            [$person['role_code']])->fetchAll(PDO::FETCH_COLUMN);
        return new Access($person,$grants);
    }

    public function directory(): array
    {
        return $this->db->query('SELECT e.user_id,e.full_name,e.role_code,e.dentist_id,e.active,e.last_login,
            u.username,d.name dentist FROM employees e JOIN users u ON u.id=e.user_id
            LEFT JOIN dentists d ON d.id=e.dentist_id ORDER BY e.active DESC,e.full_name')->fetchAll();
    }

    private function password(string $password): string
    {
        if (strlen($password)<12 || strlen($password)>72 || trim($password)==='' || str_contains($password,"\0")) {
            throw new DomainException('Use a password between 12 and 72 bytes.');
        }
        return password_hash($password,PASSWORD_DEFAULT);
    }

    public function verify(int $id, string $password): void
    {
        $hash=$this->db->query('SELECT password_hash FROM users WHERE id=?',[$id])->fetchColumn();
        if (!$hash || !password_verify($password,$hash)) throw new DomainException('Check your current password.');
    }

    public function changePassword(Access $who,string $current,string $new): void
    {
        $id = $who->person['user_id'];
        $this->verify($id,$current);
        $this->db->transaction(function () use ($id,$new,$who) {
            $this->db->query('UPDATE users SET password_hash=? WHERE id=?',[$this->password($new),$id]);
            $this->db->query('UPDATE employees SET session_key=? WHERE user_id=?',[self::key(),$id]);
            $this->log($who->person['username'],'Changed own password');
        });
    }

    public function save(Access $actor,array $data): int
    {
        $input=new Input($data);
        $id=empty($data['id']) ? 0 : $input->id();
        $name=$input->text('full_name');
        $username=$input->text('username',50);
        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/D',$username)) {
            throw new DomainException('Use 3 to 50 letters, numbers, dots, underscores or hyphens for the username.');
        }
        $role=$input->choice('role',array_keys(Access::ROLES));
        $dentist=$role==='dentist' ? $input->id('dentist') : null;
        $active=(int)$input->choice('active',['0','1']);
        $password=$data['new_password'] ?? '';
        if ($id===$actor->person['user_id']) {
            throw new DomainException('Ask another administrator to edit your staff record.');
        }
        return $this->db->transaction(function () use ($id,$role,$name,$username,$dentist,$active,$password,$actor) {
            if ($this->db->query('SELECT id FROM users WHERE username=? AND id<>?',[$username,$id])->fetchColumn()) {
                throw new DomainException('This username is already in use.');
            }
            if ($dentist && $this->db->query('SELECT user_id FROM employees WHERE dentist_id=? AND user_id<>?',[$dentist,$id])->fetchColumn()) {
                throw new DomainException('This dentist already has a staff account.');
            }
            $event=$id ? 'Updated' : 'Created';
            if ($id) {
                $admins=$this->db->query("SELECT user_id FROM employees WHERE active=1 AND role_code='admin' FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array($actor->person['user_id'],$admins,true)) Access::deny();
                if (!$this->db->query('SELECT user_id FROM employees WHERE user_id=?',[$id])->fetchColumn()) {
                    throw new DomainException('Unknown staff account.');
                }
                $this->db->query('UPDATE users SET username=? WHERE id=?',[$username,$id]);
                if ($password!=='') {
                    $this->db->query('UPDATE users SET password_hash=? WHERE id=?',[$this->password($password),$id]);
                }
                $this->db->query('UPDATE employees SET full_name=?,role_code=?,dentist_id=?,active=?,session_key=? WHERE user_id=?',
                    [$name,$role,$dentist,$active,self::key(),$id]);
            } else {
                $this->db->query('INSERT INTO users(username,password_hash) VALUES(?,?)',[$username,$this->password($password)]);
                $id=$this->db->insertId();
                $this->db->query('INSERT INTO employees(user_id,full_name,role_code,dentist_id,active,session_key) VALUES(?,?,?,?,?,?)',
                    [$id,$name,$role,$dentist,$active,self::key()]);
            }
            $this->log($actor->person['username'],"$event @$username · ".Access::ROLES[$role].($active?'':' · Disabled'));
            return $id;
        });
    }

    public function log(string $actor,string $summary): void
    {
        $this->db->query('INSERT INTO activity_log(actor,summary) VALUES(?,?)',[$actor,$summary]);
    }

    public function activity(): array
    {
        return $this->db->query('SELECT * FROM activity_log ORDER BY id DESC LIMIT 12')->fetchAll();
    }
}
