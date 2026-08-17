<?php

namespace App\Exports;

class FinancialReportExport
{
    public function __construct(
        private readonly array $rows = [],
    ) {
    }

    public function rows(): array
    {
        return $this->rows;
    }
}
