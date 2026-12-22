<?php
declare(strict_types=1);

final class StudioPlan
{
    public const MODELS = [
        'implant'=>'Dental implant', 'extraction'=>'Tooth extraction',
        'braces'=>'Orthodontics', 'jaw'=>'Maxillofacial surgery'
    ];

    public function __construct(private readonly Database $db) {}

    public function assign(int $patient,array $data,int $actor): int
    {
        $input=new Input($data);
        $model=$input->choice('model',array_keys(self::MODELS));
        $selection=ToothSelection::fromForm($data['teeth']??[]);
        $key=$input->text('request_key',32);
        if (!$patient || $patient!==$input->id('patient') || !preg_match('/^[a-f0-9]{32}$/D',$key)) {
            throw new DomainException('Reopen the patient in the studio before saving.');
        }
        if (!$selection->codes) throw new DomainException('Select at least one tooth on the chart.');
        return $this->db->transaction(function () use ($patient,$model,$key,$selection,$data,$actor) {
            $plan=new CarePlan($this->db);
            $item=$plan->add($patient,new Input(['tooth'=>implode(',',$selection->codes)]+$data),$actor);
            $this->db->query('INSERT INTO studio_entries(item_id,model,request_key) VALUES(?,?,?)',[$item,$model,$key]);
            return $item;
        });
    }

    public function history(int $patient): array
    {
        return $this->db->query("SELECT c.*,s.name service,u.username,e.model,
            CASE WHEN c.withdrawn_at IS NOT NULL THEN 'Withdrawn' ELSE COALESCE(a.status,'Planned') END status,
            (SELECT GROUP_CONCAT(tooth ORDER BY tooth SEPARATOR ', ') FROM care_teeth WHERE item_id=c.id) teeth
            FROM care_items c JOIN users u ON u.id=c.created_by JOIN services s ON s.id=c.service_id
            LEFT JOIN studio_entries e ON e.item_id=c.id LEFT JOIN appointments a ON a.id=c.appointment_id
            WHERE c.patient_id=? ORDER BY c.created_at DESC,c.id DESC",[$patient])->fetchAll();
    }
}
