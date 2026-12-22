<?php
declare(strict_types=1);

final class WorkforceActions
{
    public function __construct(private readonly Clinic $clinic) {}

    public function handle(Access $access,string $task,array $data,array $files): ?array
    {
        $staff=$this->clinic->staff;
        $id=$access->person['user_id'];
        $actor=$access->person['username'];
        $input=new Input($data);
        switch ($task) {
            case 'staff-save':
                $staff->save($access,$data);
                return ['/?p=staff','Staff account saved.'];
            case 'password':
                $staff->changePassword($access,$data['current_password']??'',$data['new_password']??'');
                $_SESSION=[];
                session_regenerate_id(true);
                return ['/','Password changed. Sign in again.'];
            case 'permissions':
                if (empty($data['matrix']) || !is_array($data['grants']??[])) {
                    throw new DomainException('Review the permission matrix and try again.');
                }
                $staff->changePermissions($data['grants']??[],$actor);
                return ['/?p=roles','Role permissions updated.'];
            case 'punch-in':
            case 'punch-out':
                $this->clinic->attendance->punch($id,$task==='punch-out');
                return ['/?p=attendance',$task==='punch-in'?'Clocked in.':'Clocked out.'];
            case 'adjust':
                $this->clinic->attendance->adjust($access,$input);
                return ['/?p=attendance&day='.$input->pastOrToday('work_day'),'Attendance saved.'];
            case 'backup':
            case 'recover':
                set_time_limit(0);
                $passphrase=$data['passphrase']??'';
                if ($task==='backup') {
                    if ($passphrase!==($data['repeat']??'')) throw new DomainException('Backup passphrases do not match.');
                    $file=$this->clinic->backups->create($passphrase);
                    $staff->log($actor,'Created backup '.$file);
                    return ['/?p=backups','Backup created. Download it and keep the passphrase separately.'];
                }
                $staff->verify($id,$data['current_password']??'');
                if (($data['confirmation']??'')!=='RESTORE') throw new DomainException('Type RESTORE to confirm.');
                $this->clinic->backups->recover($input->text('file',160,true),$passphrase,$actor,$files['archive']??null);
                $_SESSION=[];
                session_regenerate_id(true);
                return ['/','Database restored. Sign in with the account from the backup.'];
        }
        return null;
    }
}
