<?php
declare(strict_types=1);

/** FDI codes can span both dentitions in a single admission. */
final class ToothSelection
{
    private function __construct(public readonly array $codes) {}

    public static function fromForm(mixed $codes): self
    {
        if (!is_array($codes) || count($codes) > 52) {
            throw new DomainException('Check the selected teeth.');
        }
        $result = [];
        foreach ($codes as $code) {
            if (!is_string($code) || !preg_match('/^(?:[1-4][1-8]|[5-8][1-5])$/D', $code)) {
                throw new DomainException('Choose a valid FDI tooth number.');
            }
            $result[] = $code;
        }
        sort($result, SORT_STRING);
        return new self(array_values(array_unique($result)));
    }

    public static function fromList(string $csv): self
    {
        $csv = trim($csv);
        return self::fromForm($csv === '' ? [] : preg_split('/[\s,]+/', $csv));
    }
}
