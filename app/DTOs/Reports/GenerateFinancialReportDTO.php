<?php

namespace App\DTOs\Reports;

use Carbon\CarbonImmutable;

final readonly class GenerateFinancialReportDTO
{
    public function __construct(
        public string $reportType,
        public string $competence,
        public CarbonImmutable $validationDate,
        public ?int $requestedBy,
    ) {
    }
}
