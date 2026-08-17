<?php

namespace App\Services\Reports;

use InvalidArgumentException;

class ReportQueryResolver
{
    private const REPORT_FILES = [
        'boleto' => 'referencia/boleto.sql',
        'cartao' => 'referencia/cartao.sql',
        'debito' => 'referencia/debito.sql',
        'delegacia' => 'referencia/delegacia.sql',
        'pix' => 'referencia/pix.sql',
    ];

    public function pathFor(string $reportType): string
    {
        if (! array_key_exists($reportType, self::REPORT_FILES)) {
            throw new InvalidArgumentException('Unsupported report type.');
        }

        return base_path(self::REPORT_FILES[$reportType]);
    }
}
