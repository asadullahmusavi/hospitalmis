<?php
declare(strict_types=1);

final class Application
{
    private const PAGES = [
        'home' => 'Overview', 'patients' => 'Patients', 'admission' => 'Patient admission',
        'schedule' => 'Appointments', 'billing' => 'Billing', 'clinic' => 'Clinic setup'
    ];

    public function __construct(private readonly Clinic $clinic) {}

    private function redirect(string $url, string $message = ''): never
    {
        $_SESSION['flash'] = $message;
        header('Location: ' . $url, true, 303);
        exit;
    }

    private function submit(string $task, string $page, int $id): never
    {
        if (!hash_equals($_SESSION['token'], (string) ($_POST['token'] ?? ''))) {
            http_response_code(403);
            exit('Refresh and try again.');
        }
        if ($task === 'login') {
            $_SESSION['user'] = $this->clinic->authenticate(trim($_POST['username']), $_POST['password']);
            session_regenerate_id(true);
            unset($_SESSION['token']);
            $this->redirect('/');
        }
        if (!isset($_SESSION['user'])) {
            $this->redirect('/');
        }
        if ($task === 'logout') {
            $_SESSION = [];
            session_destroy();
            $this->redirect('/');
        }
        if ($task === 'patient' && $page === 'admission') {
            $patient = $this->clinic->patients->save($_POST, $_SESSION['user'], $id);
            $this->redirect('/?p=patients&id=' . $patient, $id ? 'Patient updated.' : 'Patient admitted.');
        }
        $this->clinic->save($task, $_POST, $_SESSION['user']);
        if ($task === 'book') {
            $this->redirect('/?p=schedule&day=' . urlencode($_POST['day']), 'Appointment booked.');
        }
        $this->redirect('/?' . $_SERVER['QUERY_STRING'], 'Changes saved.');
    }

    public function run(): void
    {
        $_SESSION['token'] ??= bin2hex(random_bytes(32));
        $pages = self::PAGES;
        $page = isset($pages[$_GET['p'] ?? '']) ? $_GET['p'] : 'home';
        $pid = in_array($page, ['patients','admission']) ? (int) ($_GET['id'] ?? 0) : 0;
        $today = date('Y-m-d');
        $day = Input::validDate($_GET['day'] ?? '') ? $_GET['day'] : $today;
        $error = $task = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $task = $_POST['action'] ?? '';
            try {
                $this->submit($task, $page, $pid);
            } catch (DomainException $e) {
                $error = $e->getMessage();
            } catch (PDOException $e) {
                $error = $e->getCode() === '23000'
                    ? 'Check for a booking conflict or duplicate record.'
                    : 'Unable to save. Check the fields and try again.';
            }
        }
        if (!isset($_SESSION['user'])) {
            require __DIR__ . '/Views/login.php';
            return;
        }
        $clinic = $this->clinic;
        $patients = $clinic->patients->directory();
        if ($pid && !isset($patients[$pid])) {
            $this->redirect('/?p=patients', 'Patient not found.');
        }
        $person = $pid ? $clinic->patients->find($pid) : null;
        $title = $pid ? ($page === 'admission' ? 'Edit patient' : $person['name']) : $pages[$page];
        $dentists = $clinic->dentists();
        $services = $clinic->services();
        $visits = match ($page) {
            'home' => $clinic->appointments->visits($today),
            'schedule' => $clinic->appointments->visits($day),
            'patients' => $pid ? $clinic->appointments->visits('', $pid) : null,
            'billing' => $clinic->appointments->visits('', 0, true),
            default => null
        };
        if ($page === 'home' || $page === 'billing') {
            $stats = $clinic->billing->totals();
        }
        if ($page === 'home') {
            $week = $clinic->week();
        }
        $payments = ($page === 'billing' || $pid) ? $clinic->billing->history($pid) : [];
        $flash = $_SESSION['flash'] ?? '';
        unset($_SESSION['flash']);
        require __DIR__ . '/Views/layout.php';
    }
}
