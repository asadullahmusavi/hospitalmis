<?php
declare(strict_types=1);

/** Keep record mutations scoped to the patient or ledger currently open. */
final class RecordActions
{
    public function __construct(private readonly Clinic $clinic) {}

    public function handle(string $task, string $page, int $patient, int $user, array $data, array $files, array $query): ?array
    {
        $input = new Input($data);
        if (in_array($page, ['expenses', 'billing'], true) && in_array($task, ['expense', 'void-expense'], true)) {
            $period = isset($query['start'], $query['end'])
                ? new ReportPeriod((string)$query['start'], (string)$query['end'])
                : ReportPeriod::month();
            if ($task === 'expense') {
                $spent = $input->pastOrToday('spent');
                if ($period->start > $spent || $period->end < $spent) {
                    $period = new ReportPeriod(substr($spent, 0, 7).'-01', min(date('Y-m-d'), date('Y-m-t', strtotime($spent))));
                }
                $this->clinic->expenses->record($input, $user);
                return ['/?p=expenses&'.$period->query(), 'Expense recorded.'];
            }
            if ($task === 'void-expense') {
                $this->clinic->expenses->void($input, $user);
                return ['/?p=expenses&'.$period->query(), 'Expense voided and excluded from reports.'];
            }
        }
        if ($page !== 'patients' || !$patient) {
            return null;
        }
        $url = '/?p=patients&id='.$patient;
        switch ($task) {
            case 'prescribe':
                $this->clinic->prescriptions->issue($patient, $user, $input, $data['meds'] ?? []);
                return [$url.'&tab=rx', 'Prescription saved.'];
            case 'void-rx':
                $this->clinic->prescriptions->void($patient, $user, $input);
                return [$url.'&tab=rx', 'Prescription voided.'];
            case 'upload':
                $this->clinic->images->upload($patient, $user, $input, $files['image'] ?? []);
                return [$url.'&tab=xrays', 'X-ray saved.'];
            case 'archive':
            case 'restore':
                $this->clinic->images->archive($patient, $input->id(), $user, $task === 'archive');
                return [$url.'&tab=xrays', $task === 'archive' ? 'X-ray archived.' : 'X-ray restored.'];
            case 'plan':
                $this->clinic->plans->add($patient, $input, $user);
                return [$url, 'Plan item added.'];
            case 'withdraw':
                $this->clinic->plans->withdraw($patient, $input->id());
                return [$url, 'Plan item withdrawn.'];
        }
        return null;
    }
}
