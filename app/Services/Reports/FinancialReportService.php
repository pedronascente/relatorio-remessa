<?php

namespace App\Services\Reports;

use App\Contracts\Reports\FinancialReportGeneratorInterface;
use App\Contracts\Reports\FinancialReportRepositoryInterface;
use App\DTOs\Reports\GenerateFinancialReportDTO;
use App\Enums\ReportStatus;
use App\Jobs\GenerateFinancialReportJob;
use App\Models\FinancialReportHistory;

class FinancialReportService implements FinancialReportGeneratorInterface
{
    public function __construct(
        private readonly FinancialReportRepositoryInterface $repository,
    ) {
    }

    public function generate(GenerateFinancialReportDTO $payload): FinancialReportHistory
    {
        $history = $this->repository->createPending($payload);

        GenerateFinancialReportJob::dispatch($history->id);

        return $history->refresh();
    }

    public function retry(FinancialReportHistory $history): FinancialReportHistory
    {
        $history->forceFill([
            'status' => ReportStatus::Pending,
            'error_message' => null,
            'started_at' => null,
            'finished_at' => null,
        ])->save();

        GenerateFinancialReportJob::dispatch($history->id);

        return $history->refresh();
    }
}
