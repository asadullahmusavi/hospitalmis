<?php
declare(strict_types=1);

final class PatientImages
{
    public const TYPES = ['Panoramic', 'Periapical', 'Bitewing', 'Occlusal', 'Cephalometric', 'Other'];
    private const LIMIT = 10 * 1024 * 1024;
    private const CHUNK = 256 * 1024;

    public function __construct(private readonly Database $db) {}

    public function upload(int $patient, int $user, Input $input, array $file): void
    {
        $path = $file['tmp_name'] ?? '';
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)
            || filesize($path) > self::LIMIT) {
            throw new DomainException('Select one JPEG or PNG up to 10 MB.');
        }
        $info = @getimagesize($path);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)
            || $info[0] * $info[1] > 40000000 || !$info[0] || !$info[1]) {
            throw new DomainException('Choose a JPEG or PNG image of up to 40 megapixels.');
        }
        $end = $info[2] === IMAGETYPE_PNG ? "IEND\xae\x42\x60\x82" : "\xff\xd9";
        if (file_get_contents($path, false, null, -strlen($end)) !== $end) {
            throw new DomainException('The image appears incomplete. Export it again as a JPEG or PNG.');
        }
        $teeth = ToothSelection::fromList($input->text('tooth', 210, true));
        $this->db->transaction(function () use ($patient, $user, $input, $path, $info, $teeth) {
            $size = filesize($path);
            $this->db->query(
                'INSERT INTO patient_xrays(patient_id,captured_on,image_type,notes,mime,byte_count,uploaded_by)
                 VALUES(?,?,?,?,?,?,?)',
                [$patient, $input->pastOrToday('captured'), $input->choice('type', self::TYPES),
                 $input->text('notes', 1000, true), $info['mime'], $size, $user]
            );
            $id = $this->db->insertId();
            foreach ($teeth->codes as $code) {
                $this->db->query('INSERT INTO xray_teeth(xray_id,tooth) VALUES(?,?)', [$id, $code]);
            }
            for ($offset = 0, $part = 0; $offset < $size; $offset += self::CHUNK, $part++) {
                $chunk = file_get_contents($path, false, null, $offset, self::CHUNK);
                if ($chunk === false || strlen($chunk) !== min(self::CHUNK, $size - $offset)) {
                    throw new DomainException('Could not read the entire image. Please upload it again.');
                }
                $this->db->query('INSERT INTO xray_chunks(xray_id,part_no,payload) VALUES(?,?,?)',
                    [$id, $part, $chunk]);
            }
        });
    }

    public function history(int $patient): array
    {
        return $this->db->query(
            "SELECT x.*, (SELECT GROUP_CONCAT(tooth ORDER BY tooth SEPARATOR ', ')
                           FROM xray_teeth WHERE xray_id=x.id) teeth
             FROM patient_xrays x WHERE patient_id=? ORDER BY captured_on DESC,id DESC", [$patient]
        )->fetchAll();
    }

    public function archive(int $patient, int $id, int $user, bool $archive): void
    {
        $changed = $this->db->query(
            'UPDATE patient_xrays SET archived_at=IF(?,NOW(),NULL), archived_by=?
             WHERE id=? AND patient_id=? AND (archived_at IS NULL)=?',
            [(int)$archive, $archive ? $user : null, $id, $patient, (int)$archive]
        );
        if (!$changed->rowCount()) {
            throw new DomainException('The X-ray is unavailable or its status has changed.');
        }
    }

    public function serve(int $patient, int $id, bool $download): void
    {
        $image = $this->db->query(
            'SELECT mime,byte_count FROM patient_xrays WHERE id=? AND patient_id=?', [$id, $patient]
        )->fetch();
        if (!$image || !in_array($image['mime'],['image/png','image/jpeg'],true)) {
            http_response_code(404);
            return;
        }
        session_write_close();
        $extension = $image['mime'] === 'image/png' ? 'png' : 'jpg';
        $mode = $download ? 'attachment' : 'inline';
        header('X-Content-Type-Options: nosniff');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('Content-Type: ' . $image['mime']);
        header('Content-Length: ' . $image['byte_count']);
        header("Content-Disposition: $mode; filename=\"xray-$id.$extension\"");
        $chunks = $this->db->query('SELECT payload FROM xray_chunks WHERE xray_id=? ORDER BY part_no', [$id]);
        foreach ($chunks as $chunk) {
            echo $chunk['payload'];
        }
    }
}
