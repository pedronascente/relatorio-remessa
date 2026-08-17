<?php

namespace App\Console\Commands;

use App\DTOs\Reports\ReportQueryParametersDTO;
use App\Services\Reports\CartaoReportQuery;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

class ProbeCartaoReportQuery extends Command
{
    protected $signature = 'reports:probe-cartao {--competence=07/2026} {--validation-date=2026-07-31} {--limit=25}';

    protected $description = 'Runs a limited cartao report query probe against the external reports database.';

    public function handle(CartaoReportQuery $query): int
    {
        $startedAt = microtime(true);

        try {
            $rows = $query->rows($this->parameters(), (int) $this->option('limit'));
        } catch (Throwable $exception) {
            $this->error('Cartao query probe failed. Check parameters, indexes and external database permissions.');
            $this->line('Exception: ' . $exception::class);
            $this->line('Code: ' . (string) $exception->getCode());

            if ($this->getOutput()->isVerbose()) {
                $this->line('Message: ' . $exception->getMessage());
            }

            return self::FAILURE;
        }

        $this->info('Cartao query probe: OK');
        $this->line('Rows returned: ' . count($rows));
        $this->line('Elapsed seconds: ' . number_format(microtime(true) - $startedAt, 2, '.', ''));

        return self::SUCCESS;
    }

    private function parameters(): ReportQueryParametersDTO
    {
        $competence = (string) $this->option('competence');
        [$month, $year] = explode('/', $competence);

        return new ReportQueryParametersDTO(
            competence: $competence,
            competenceKey: $month . $year,
            validationDate: CarbonImmutable::createFromFormat('Y-m-d', (string) $this->option('validation-date')),
            competenceEndDate: CarbonImmutable::create((int) $year, (int) $month, 1)->endOfMonth(),
            formedDiscountLimitDate: CarbonImmutable::createFromFormat('Y-m-d', '2025-08-06'),
        );
    }
}
