<?php

namespace App\Console\Commands;

use App\DTOs\Reports\ReportQueryParametersDTO;
use App\Services\Reports\PixReportQuery;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

class ProbePixReportQuery extends Command
{
    protected $signature = 'reports:probe-pix {--competence=07/2026} {--validation-date=2026-07-31} {--limit=25}';

    protected $description = 'Runs a limited PIX report query probe against the external reports database.';

    public function handle(PixReportQuery $query): int
    {
        $startedAt = microtime(true);

        try {
            $rows = $query->rows($this->parameters(), (int) $this->option('limit'));
        } catch (Throwable $exception) {
            $this->error('PIX query probe failed. Check parameters, indexes and external database permissions.');
            $this->line('Exception: ' . $exception::class);
            $this->line('Code: ' . (string) $exception->getCode());

            if ($this->getOutput()->isVerbose()) {
                $this->line('Message: ' . $exception->getMessage());
            }

            return self::FAILURE;
        }

        $this->info('PIX query probe: OK');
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
