<?php
declare(strict_types=1);

final class Application
{
    private const PAGES = [
        'studio'=>'3D dental studio', 'home' => 'Overview', 'patients' => 'Patients', 'admission' => 'Patient admission',
        'schedule' => 'Appointments', 'followups' => 'Follow-ups', 'billing' => 'Billing',
        'purchases'=>'Purchasing','pos'=>'Point of sale','inventory'=>'Inventory','payroll'=>'Payroll','settings'=>'Appearance',
        'expenses' => 'Expenses', 'reports' => 'Financial reports', 'attendance'=>'Attendance',
        'staff'=>'Staff accounts','roles'=>'Roles & permissions','clinic'=>'Clinic setup','backups'=>'Backup & restore'
    ];

    public function __construct(private readonly Clinic $clinic) {}

    private function redirect(string $url, string $message = ''): never
    {
        $_SESSION['flash'] = $message;
        header('Location: ' . $url, true, 303);
        exit;
    }

    private function submit(string $task, string $page, int $id, ?Access $access): never
    {
        if (!hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) {
            http_response_code(403);
            exit('Refresh and try again.');
        }
        if ($task === 'login') {
            [$_SESSION['user'],$_SESSION['session_key']]=$this->clinic->staff->authenticate(
                trim($_POST['username']??''),$_POST['password']??''
            );
            session_regenerate_id(true);
            unset($_SESSION['token']);
            $this->redirect('/');
        }
        if (!$access) {
            $this->redirect('/');
        }
        if ($task === 'logout') {
            $_SESSION = [];
            session_destroy();
            $this->redirect('/');
        }
        if (!$access->allowsAction($task) || !$this->clinic->assigned($access,$task,new Input($_POST))) {
            Access::deny();
        }
        if ($task==='studio-plan' && $page==='studio' && $id) {
            $item=$this->clinic->studio->assign($id,$_POST,$_SESSION['user']);
            $this->redirect('/?p=patients&id='.$id.'&tab=history','Procedure #'.$item.' saved to the treatment plan.');
        }
        $result=(new Operations($this->clinic))->handle($task,$_POST,$_SESSION['user']);
        if ($result) $this->redirect(...$result);
        $result=(new WorkforceActions($this->clinic))->handle($access,$task,$_POST,$_FILES);
        if ($result) $this->redirect(...$result);
        if ($task === 'patient' && $page === 'admission') {
            $patient = $this->clinic->patients->save($_POST, $_SESSION['user'], $id, $access->can('care'));
            if (isset($_POST['open_studio']) && $access->can('care')) {
                $this->redirect('/?p=studio&id='.$patient,'Admission saved. Choose the teeth for this procedure.');
            }
            $this->redirect('/?p=patients&id=' . $patient, $id ? 'Patient updated.' : 'Patient admitted.');
        }
        $result = (new RecordActions($this->clinic))->handle(
            $task, $page, $id, $_SESSION['user'], $_POST, $_FILES, $_GET
        );
        if ($result !== null) {
            $this->redirect(...$result);
        }
        $this->clinic->save($task, $_POST, $_SESSION['user']);
        if ($task === 'book' || $task === 'reschedule') {
            $this->redirect('/?p=schedule&day=' . urlencode($_POST['day']), $task === 'book' ? 'Appointment booked.' : 'Appointment rescheduled.');
        }
        $this->redirect('/?' . ($_SERVER['QUERY_STRING'] ?? 'p=home'), 'Changes saved.');
    }

    public function run(): void
    {
        $_SESSION['token'] ??= bin2hex(random_bytes(32));
        $pages = self::PAGES;
        $page = isset($pages[$_GET['p'] ?? '']) ? $_GET['p'] : 'home';
        $pid = in_array($page, ['patients','admission','studio']) ? (int) ($_GET['id'] ?? 0) : 0;
        $access = isset($_SESSION['user'],$_SESSION['session_key'])
            ? $this->clinic->staff->identity($_SESSION['user'],$_SESSION['session_key']) : null;
        if (!$access) unset($_SESSION['user'],$_SESSION['session_key']);
        if ($access && !$access->page($page)) Access::deny();
        if ($access && $page==='studio' && $pid && !$access->can('care')) Access::deny();
        $today = date('Y-m-d');
        $day = Input::validDate($_GET['day'] ?? '') ? $_GET['day'] : $today;
        $error = $task = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $task = $_POST['action'] ?? '';
            try {
                if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                    throw new DomainException('The upload exceeds the server limit. Check the file size.');
                }
                $this->submit($task, $page, $pid, $access);
            } catch (DomainException $e) {
                $error = $e->getMessage();
            } catch (PDOException $e) {
                $error = $e->getCode() === '23000'
                    ? match($task) {
                        'purchase'=>'Check the supplier invoice reference and batch numbers for duplicates.',
                        'studio-plan'=>'This entry is already saved or unavailable. Check patient history before trying again.',
                        'supplier'=>'A supplier already uses this name.',
                        'settle','refund'=>'This transaction was already recorded. Review the ledger.',
                        default=>'Check for a booking conflict or duplicate record.'
                    }
                    : 'Unable to save. Check the fields and try again.';
            }
        }
        if (!$access) {
            if (isset($_GET['image']) || isset($_GET['csv']) || isset($_GET['backup'])) {
                http_response_code(401);
                return;
            }
            $flash=$_SESSION['flash']??'';
            unset($_SESSION['flash']);
            require __DIR__ . '/Views/login.php';
            return;
        }
        if ($page === 'patients' && $pid && isset($_GET['image'])) {
            if (!$access->can('xrays')) Access::deny();
            $this->clinic->images->serve($pid, (int)$_GET['image'], isset($_GET['download']));
            return;
        }
        if (isset($_GET['busyTimes'])) {
            if (!$access->can('schedule')) Access::deny();
            header('Content-Type: application/json');
            try {
                echo json_encode($this->clinic->appointments->busyTimes(new Input($_GET)), JSON_THROW_ON_ERROR);
            } catch (DomainException $e) {
                http_response_code(422);
                echo json_encode(['error' => $e->getMessage()]);
            }
            return;
        }
        $clinic = $this->clinic;
        $me=$access->person;
        $pages=array_filter($pages,[$access,'page'],ARRAY_FILTER_USE_KEY);
        $shift=$clinic->attendance->current($me['user_id']);
        if ($page==='purchases') {
            $suppliers=$clinic->purchasing->suppliers();
            $invoices=$clinic->purchasing->invoices();
            $installments=$clinic->purchasing->payments();
            $details=$clinic->purchasing->details();
            $stock=$clinic->inventory->items();
            $view=($_GET['view']??'')==='suppliers'?'suppliers':'invoices';
        }
        if ($page==='payroll') {
            try {
                $month=Payroll::month((string)($_GET['month']??date('Y-m')));
            } catch (DomainException $e) {
                $error=$e->getMessage();
                $month=date('Y-m-01');
            }
            $register=$clinic->payroll->register($month);
        }
        if (in_array($page,['inventory','pos'],true)) {
            $stock=$clinic->inventory->items();
            $view=in_array($_GET['view']??'', $page==='pos'?['history','returns']:['history','lots'],true)?$_GET['view']:'items';
            if ($page==='inventory') $lots=$clinic->inventory->lots();
            if ($view==='history' || $view==='returns') {
                try {
                    $period=new ReportPeriod((string)($_GET['start']??date('Y-m-01')),(string)($_GET['end']??$today));
                } catch (DomainException $e) {
                    $period=ReportPeriod::month();
                    $error=$e->getMessage();
                }
                if ($view==='returns') $returns=$clinic->returns->history($period);
                else $moves=$clinic->inventory->movements($period,$page==='pos');
            }
        }
        if ($page==='attendance') {
            $day=min($today,$day);
            $scope=$access->can('supervise') ? null : $me['user_id'];
            $roster=$clinic->attendance->day($day,$scope);
            $month=$clinic->attendance->month($day,$scope);
            if (isset($_GET['csv'])) {
                $clinic->attendance->export($month);
                return;
            }
        }
        if ($page==='staff' || $page==='roles') {
            $team=$clinic->staff->directory();
            $permissions=$clinic->staff->permissions();
            $activity=$clinic->staff->activity();
        }
        if ($page==='backups') {
            if (isset($_GET['backup'])) {
                try {
                    $clinic->backups->download((string)$_GET['backup']);
                } catch (DomainException $e) {
                    http_response_code(404);
                }
                return;
            }
            $files=$clinic->backups->files();
        }
        if (in_array($page, ['expenses','reports'], true)) {
            try {
                $period = isset($_GET['start'], $_GET['end'])
                    ? new ReportPeriod((string)$_GET['start'], (string)$_GET['end'])
                    : ReportPeriod::month();
            } catch (DomainException $e) {
                $period = ReportPeriod::month();
                $error = $e->getMessage().' Showing this month.';
            }
            if ($page === 'expenses') {
                $expenses = $clinic->expenses->ledger($period);
            } else {
                $summary = $clinic->reports->summarize($period);
                if (!$error && isset($_GET['csv'])) {
                    $clinic->reports->export($period, $summary);
                    return;
                }
                $comparison=$clinic->reports->comparison($period);
                $trend = $clinic->reports->trend($period, $summary['daily']);
            }
        }
        $patients = $access->can('directory') ? $clinic->patients->directory() : [];
        if ($pid && !isset($patients[$pid])) {
            $this->redirect('/?p=patients', 'Patient not found.');
        }
        $person = $pid ? $clinic->patients->find($pid) : null;
        $tab = 'overview';
        if ($page === 'patients' && $pid) {
            $tab = in_array($_GET['tab'] ?? '', ['rx','xrays','history'], true) ? $_GET['tab'] : 'overview';
            if ((in_array($tab,['rx','xrays'],true) && !$access->can($tab)) ||
                ($tab==='history' && !$access->can('care') && !$access->can('schedule'))) Access::deny();
            $tabCounts = $clinic->patients->tabCounts($pid);
            if ($tab === 'rx') {
                $prescriptions = $clinic->prescriptions->history($pid);
            } elseif ($tab === 'xrays') {
                $images = $clinic->images->history($pid);
            }
        }
        if ($pid && $access->can('care') && in_array($page,['patients','studio'],true)) {
            $timeline=$clinic->studio->history($pid);
        }
        $title = $pid ? ($page === 'admission' ? 'Edit patient' : $person['name']) : $pages[$page];
        $dentists = $clinic->dentists();
        $services = $clinic->services();
        $visits = match ($page) {
            'home' => $access->can('schedule') ? $clinic->appointments->visits($today) : null,
            'schedule' => $clinic->appointments->visits($day),
            'patients' => $pid && ($access->can('care') || $access->can('schedule')) && in_array($tab, ['overview','history'], true) ? $clinic->appointments->visits('', $pid, preview: $tab === 'overview') : null,
            'billing' => $clinic->appointments->visits('', 0, true),
            default => null
        };
        if (($page === 'home' && $access->can('billing')) || $page === 'billing') {
            $stats = $clinic->billing->totals();
        }
        if ($page==='home' && (isset($visits) || isset($stats))) {
            $activity=$clinic->dashboard->activity(isset($visits));
        }
        $dueCount = $access->can('care') ? $clinic->plans->dueCount() : 0;
        if ($page === 'followups' || ($page === 'patients' && $pid && $tab==='overview' && $access->can('care'))) {
            $items = $clinic->plans->items($pid);
        }
        if ($page==='home' && isset($_GET['pulse'])) {
            header('Cache-Control: no-store');
            require __DIR__.'/Views/partials/pulse.php';
            return;
        }
        $payments = ($page === 'billing' || ($pid && isset($visits) && $access->can('billing'))) ? $clinic->billing->history($pid) : [];
        $flash = $_SESSION['flash'] ?? '';
        unset($_SESSION['flash']);
        require __DIR__ . '/Views/layout.php';
    }
}
