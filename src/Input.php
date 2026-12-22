<?php
declare(strict_types=1);

final class Input
{
    public function __construct(private readonly array $fields) {}

    public function text(string $name, int $limit = 100, bool $optional = false): string
    {
        $raw = $this->fields[$name] ?? '';
        $value = is_scalar($raw) ? trim((string) $raw) : '';
        if ((!$optional && $value === '') || !preg_match('/^.{0,' . $limit . '}$/usD', $value)) {
            throw new DomainException("Check the $name field. Use up to $limit characters.");
        }
        return $value;
    }

    public function id(string $field = 'id'): int
    {
        $id = filter_var($this->fields[$field] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            throw new DomainException("Select a valid $field.");
        }
        return $id;
    }

    public function amount(string $field): int
    {
        $value = $this->text($field, 8);
        if (!preg_match('/^[0-9]+$/D', $value)) {
            throw new DomainException('Enter a whole amount in AFN.');
        }
        return (int) $value;
    }

    public function choice(string $field, array $options): string
    {
        $value = $this->text($field);
        if (!in_array($value, $options, true)) {
            throw new DomainException("Choose a valid $field.");
        }
        return $value;
    }

    public function pastOrToday(string $field): string
    {
        $day = $this->text($field, 10);
        if (!self::validDate($day) || $day > date('Y-m-d')) {
            throw new DomainException('Choose a valid date up to today.');
        }
        return $day;
    }

    public static function validDate(string $day): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $day);
        return $date && $date->format('Y-m-d') === $day && $day >= '1900-01-01';
    }
}
