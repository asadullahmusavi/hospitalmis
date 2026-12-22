<?php
declare(strict_types=1);

final class VisitQueue
{
    public function __construct(private readonly Database $db) {}

    public static function stage(array $visit): string
    {
        if ($visit['status'] !== 'Booked') {
            return $visit['status'];
        }
        return $visit['seated_at'] ? 'In chair' : ($visit['arrived_at'] ? 'Waiting' : 'Booked');
    }

    public function advance(int $id, bool $seat): void
    {
        $this->db->transaction(function () use ($id, $seat) {
            $appointment = $this->db->query(
                "SELECT id FROM appointments WHERE id=? AND status='Booked'
                 AND DATE(starts_at)=CURDATE() FOR UPDATE", [$id]
            )->fetchColumn();
            if (!$appointment) {
                throw new DomainException('Choose an open appointment for today.');
            }
            if ($seat) {
                $updated = $this->db->query(
                    'UPDATE visit_flow SET seated_at=NOW() WHERE appointment_id=? AND seated_at IS NULL', [$id]
                );
            } else {
                $updated = $this->db->query(
                    'INSERT INTO visit_flow(appointment_id) SELECT ? WHERE NOT EXISTS
                     (SELECT 1 FROM visit_flow WHERE appointment_id=?)', [$id,$id]
                );
            }
            if (!$updated->rowCount()) {
                throw new DomainException('The queue has changed. Check the current visit status.');
            }
        });
    }
}
