<?php
declare(strict_types=1);

/** The same policy controls navigation, reads, downloads and every mutation. */
final class Access
{
    public const ROLES = [
        'admin'=>'Administrator', 'dentist'=>'Dentist', 'receptionist'=>'Receptionist', 'accountant'=>'Accountant'
    ];
    public const GROUPS = [
        'Patient care'=>[
            'directory'=>'View patient directory and contact details',
            'intake'=>'Register patients and edit personal details',
            'schedule'=>'Book, reschedule, cancel and check in',
            'care'=>'Manage charts, plans, treatment and follow-ups',
            'rx'=>'View and issue prescriptions',
            'xrays'=>'View, upload and archive X-rays',
        ],
        'Supplies'=>['purchases'=>'Manage suppliers, purchases and payments','refunds'=>'Refund POS sales','inventory'=>'Manage stock and batches','pos'=>'Sell products and review receipts'],
        'Finance'=>['payroll'=>'Set salary and record payroll',
            'billing'=>'Manage invoices and collect payments',
            'expenses'=>'Record and void expenses',
            'reports'=>'View and export financial reports',
        ],
        'Workforce'=>[
            'supervise'=>'Review and correct team attendance',
        ],
    ];
    public const ADMIN_ONLY = ['staff'=>'Staff and permissions','clinic'=>'Clinic setup','backups'=>'Backup and restore'];
    public const DEPENDS = ['refunds'=>'pos','intake'=>'directory','schedule'=>'directory','care'=>'directory','rx'=>'care','xrays'=>'care'];
    public const DEFAULTS = [
        'admin'=>[], 'dentist'=>['directory','intake','schedule','care','rx','xrays'],
        'receptionist'=>['directory','intake','schedule'], 'accountant'=>['billing','expenses','reports','payroll','pos']
    ];
    private const PAGES = [
        'purchases'=>'purchases',
        'inventory'=>'inventory','pos'=>'pos','payroll'=>'payroll','settings'=>'self',
        'studio'=>'self','home'=>'self', 'attendance'=>'self', 'patients'=>'directory', 'admission'=>'intake',
        'schedule'=>'schedule', 'followups'=>'care', 'billing'=>'billing','expenses'=>'expenses',
        'reports'=>'reports','clinic'=>'clinic','staff'=>'staff','roles'=>'staff','backups'=>'backups'
    ];
    private const ACTIONS = [
        'supplier'=>'purchases','purchase'=>'purchases','settle'=>'purchases','refund'=>'refunds',
        'terms'=>'payroll','payroll-pay'=>'payroll','item'=>'inventory','receive'=>'inventory',
        'issue'=>'inventory','sale'=>'pos','samples'=>'clinic',
        'patient'=>'intake','book'=>'schedule','reschedule'=>'schedule','cancel'=>'schedule','arrive'=>'schedule',
        'seat'=>'care','complete'=>'care','studio-plan'=>'care','plan'=>'care','withdraw'=>'care',
        'prescribe'=>'rx','void-rx'=>'rx','upload'=>'xrays','archive'=>'xrays','restore'=>'xrays',
        'dentist'=>'clinic','service'=>'clinic','pay'=>'billing','expense'=>'expenses','void-expense'=>'expenses',
        'staff-save'=>'staff','permissions'=>'staff','password'=>'self','punch-in'=>'self','punch-out'=>'self',
        'adjust'=>'supervise','backup'=>'backups','recover'=>'backups'
    ];

    public function __construct(public readonly array $person, private readonly array $grants) {}

    public function can(string $key): bool
    {
        if ($key === 'self' || $this->person['role_code'] === 'admin') return true;
        if (isset(self::ADMIN_ONLY[$key])) return false;
        return in_array($key, $this->grants, true) &&
            (!isset(self::DEPENDS[$key]) || $this->can(self::DEPENDS[$key]));
    }

    public function page(string $page): bool
    {
        return isset(self::PAGES[$page]) && $this->can(self::PAGES[$page]);
    }

    public function allowsAction(string $task): bool
    {
        return isset(self::ACTIONS[$task]) && $this->can(self::ACTIONS[$task]);
    }

    public function assigned(?int $dentist): bool
    {
        return $this->person['role_code'] !== 'dentist' || $this->person['dentist_id'] === $dentist;
    }

    public static function deny(): never
    {
        http_response_code(403);
        require __DIR__.'/Views/denied.php';
        exit;
    }
}
