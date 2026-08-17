<?php

namespace App\DTOs\Reports;

use Carbon\CarbonImmutable;

final readonly class ReportQueryParametersDTO
{
    public function __construct(
        public string $competence,
        public string $competenceKey,
        public CarbonImmutable $validationDate,
        public CarbonImmutable $competenceEndDate,
        public CarbonImmutable $formedDiscountLimitDate,
    ) {
    }

    public static function fromHistoryParameters(array $parameters): self
    {
        [$month, $year] = explode('/', (string) $parameters['competence']);

        return new self(
            competence: (string) $parameters['competence'],
            competenceKey: $month . $year,
            validationDate: CarbonImmutable::createFromFormat('Y-m-d', (string) $parameters['validation_date']),
            competenceEndDate: CarbonImmutable::create((int) $year, (int) $month, 1)->endOfMonth(),
            formedDiscountLimitDate: CarbonImmutable::createFromFormat('Y-m-d', '2025-08-06'),
        );
    }
}
