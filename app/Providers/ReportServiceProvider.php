<?php

namespace App\Providers;

use App\Contracts\Reports\FinancialReportGeneratorInterface;
use App\Contracts\Reports\FinancialReportRepositoryInterface;
use App\Repositories\FinancialReportRepository;
use App\Services\Reports\FinancialReportService;
use Illuminate\Support\ServiceProvider;

class ReportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FinancialReportRepositoryInterface::class, FinancialReportRepository::class);
        $this->app->bind(FinancialReportGeneratorInterface::class, FinancialReportService::class);
    }
}
