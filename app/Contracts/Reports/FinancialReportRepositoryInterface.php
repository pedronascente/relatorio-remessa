<?php

namespace App\Contracts\Reports;

use App\DTOs\Reports\GenerateFinancialReportDTO;
use App\Models\FinancialReportHistory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface FinancialReportRepositoryInterface
{
    public function paginate(array $filters = []): LengthAwarePaginator;

    public function createPending(GenerateFinancialReportDTO $payload): FinancialReportHistory;

    public function findById(int $id): ?FinancialReportHistory;

    public function delete(FinancialReportHistory $history): void;
}
