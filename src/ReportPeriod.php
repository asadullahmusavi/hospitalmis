<?php
declare(strict_types=1);

final class ReportPeriod
{
    public function __construct(public readonly string $start, public readonly string $end)
    {
        if (!Input::validDate($start) || !Input::validDate($end) || $start > $end || $end > '9999-12-30') {
            throw new DomainException('Choose a valid date range with the start on or before the end.');
        }
    }

    public static function month(): self
    {
        return new self(date('Y-m-01'), date('Y-m-d'));
    }

    public function query(): string
    {
        return http_build_query(['start'=>$this->start, 'end'=>$this->end]);
    }

    public function bounds(): array
    {
        return [$this->start, date('Y-m-d', strtotime($this->end.' +1 day'))];
    }
}
