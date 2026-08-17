<?php

namespace Tests\Feature;

use App\Services\Reports\ReportOutputContract;
use Tests\TestCase;

class ReportOutputContractTest extends TestCase
{
    /**
     * @dataProvider reportTypes
     */
    public function test_reference_file_header_matches_the_output_contract(string $reportType): void
    {
        $contract = new ReportOutputContract();
        $path = $contract->referencePathFor($reportType);
        $header = fgets(fopen($path, 'rb'));

        $this->assertIsString($header);
        $this->assertSame(
            $contract->headersFor($reportType),
            explode("\t", trim($header)),
        );
    }

    public static function reportTypes(): array
    {
        return [
            'boleto' => ['boleto'],
            'cartao' => ['cartao'],
            'debito' => ['debito'],
            'delegacia' => ['delegacia'],
            'pix' => ['pix'],
        ];
    }
}
