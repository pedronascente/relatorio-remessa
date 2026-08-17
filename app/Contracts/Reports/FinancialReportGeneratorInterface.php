<?php

namespace App\Contracts\Reports;

use App\DTOs\Reports\GenerateFinancialReportDTO;
use App\Models\FinancialReportHistory;

interface FinancialReportGeneratorInterface
{
    public function generate(GenerateFinancialReportDTO $payload): FinancialReportHistory;
}
