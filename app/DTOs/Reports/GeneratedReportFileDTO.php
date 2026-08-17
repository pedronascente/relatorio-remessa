<?php

namespace App\DTOs\Reports;

final readonly class GeneratedReportFileDTO
{
    public function __construct(
        public string $fileName,
        public string $filePath,
        public int $fileSize,
        public int $totalRecords,
    ) {
    }
}
