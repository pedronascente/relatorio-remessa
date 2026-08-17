<?php

namespace App\Services\Reports;

use App\DTOs\Reports\GeneratedReportFileDTO;
use App\DTOs\Reports\ReportQueryParametersDTO;
use App\Models\FinancialReportHistory;
use DateTimeImmutable;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Throwable;

class ExcelReportGenerator
{
    private const DATE_HEADERS = [
        'dataassociacao', 'datareassociacao', 'dataformatura', 'datarevalida',
        'data_desconto', 'data_isento',
    ];

    private const NUMERIC_HEADERS = [
        'crm', 'tipoassoc', 'residente', 'desconto_formado', 'novo_desconto_formado',
        'desconto_promocional', 'desconto_promocional_30', 'desconto_promocional_50',
        'desconto_promocional_75', 'desconto_crm', 'isento', 'isento_50',
        'assoc_residencia', 'socio_amerers', 'socio', 'quantidade_mensalidades_cobradas',
        'valor_lancamento',
    ];

    public function __construct(
        private readonly ReportOutputContract $outputContract,
        private readonly PixReportQuery $pixReportQuery,
        private readonly DelegaciaReportQuery $delegaciaReportQuery,
        private readonly BoletoReportQuery $boletoReportQuery,
        private readonly CartaoReportQuery $cartaoReportQuery,
        private readonly DebitoReportQuery $debitoReportQuery,
    ) {}

    public function isAvailable(): bool
    {
        return true;
    }

    public function generate(FinancialReportHistory $history): GeneratedReportFileDTO
    {
        $headers = $this->outputContract->headersFor($history->report_type);
        $rows = $this->rowsFor($history, $headers);
        $fileName = sprintf(
            '%s_%s_%s.xlsx',
            $history->report_type,
            str_replace('/', '', $history->competence),
            substr($history->uuid, 0, 8),
        );
        $filePath = 'reports/'.$fileName;
        $temporaryPath = tempnam(sys_get_temp_dir(), 'financial-report-');

        if ($temporaryPath === false) {
            throw new RuntimeException('Nao foi possivel criar o arquivo temporario do relatorio.');
        }

        try {
            $this->writeSpreadsheet($temporaryPath, $history->report_name, $headers, $rows);
            $stream = fopen($temporaryPath, 'rb');

            if ($stream === false) {
                throw new RuntimeException('Nao foi possivel abrir o arquivo temporario do relatorio.');
            }

            try {
                if (! Storage::disk('local')->put($filePath, $stream)) {
                    throw new RuntimeException('Nao foi possivel armazenar o relatorio gerado.');
                }
            } finally {
                fclose($stream);
            }
        } finally {
            @unlink($temporaryPath);
        }

        return new GeneratedReportFileDTO(
            fileName: $fileName,
            filePath: $filePath,
            fileSize: Storage::disk('local')->size($filePath),
            totalRecords: count($rows),
        );
    }

    private function rowsFor(FinancialReportHistory $history, array $headers): array
    {
        $parameters = ReportQueryParametersDTO::fromHistoryParameters($history->parameters ?? []);

        if ($history->report_type === 'pix' && config('reports.pix_source') === 'database') {
            return $this->pixReportQuery->rows($parameters);
        }

        if ($history->report_type === 'delegacia' && config('reports.delegacia_source') === 'database') {
            return $this->delegaciaReportQuery->rows($parameters);
        }

        if ($history->report_type === 'boleto' && config('reports.boleto_source') === 'database') {
            return $this->boletoReportQuery->rows($parameters);
        }

        if ($history->report_type === 'cartao' && config('reports.cartao_source') === 'database') {
            return $this->cartaoReportQuery->rows($parameters);
        }

        if ($history->report_type === 'debito' && config('reports.debito_source') === 'database') {
            return $this->debitoReportQuery->rows($parameters);
        }

        $sourcePath = $this->outputContract->referencePathFor($history->report_type);

        if (! is_file($sourcePath)) {
            throw new RuntimeException('Arquivo de referencia nao encontrado para geracao.');
        }

        $lines = file($sourcePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false) {
            throw new RuntimeException('Nao foi possivel ler o arquivo de referencia.');
        }

        array_shift($lines);

        return array_map(static function (string $line) use ($headers): array {
            return array_combine($headers, explode("\t", $line)) ?: [];
        }, $lines);
    }

    private function writeSpreadsheet(string $path, string $title, array $headers, array $rows): void
    {
        $spreadsheet = new Spreadsheet;

        try {
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle(mb_substr($title, 0, 31));
            $lastColumn = Coordinate::stringFromColumnIndex(count($headers));

            foreach ($headers as $index => $header) {
                $sheet->setCellValueExplicit([$index + 1, 1], $header, DataType::TYPE_STRING);
            }

            foreach ($rows as $rowIndex => $row) {
                $values = (array) $row;

                foreach ($headers as $columnIndex => $header) {
                    $value = $values[$header] ?? null;
                    $cell = [$columnIndex + 1, $rowIndex + 2];

                    if ($value === null || $value === '\\N') {
                        $sheet->setCellValue($cell, null);
                    } elseif (in_array($header, self::DATE_HEADERS, true) && $this->isValidDate($value)) {
                        $sheet->setCellValueExplicit(
                            $cell,
                            Date::PHPToExcel(new DateTimeImmutable((string) $value)),
                            DataType::TYPE_NUMERIC,
                        );
                    } elseif (in_array($header, self::NUMERIC_HEADERS, true) && is_numeric($value)) {
                        $sheet->setCellValueExplicit($cell, (float) $value, DataType::TYPE_NUMERIC);
                    } else {
                        $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
                    }
                }
            }

            $lastRow = count($rows) + 1;
            $sheet->freezePane('A2');
            $sheet->setAutoFilter("A1:{$lastColumn}{$lastRow}");
            $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '145C4E']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getStyle("A1:{$lastColumn}{$lastRow}")
                ->getAlignment()
                ->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension(1)->setRowHeight(24);

            foreach (self::DATE_HEADERS as $header) {
                $index = array_search($header, $headers, true);

                if ($index !== false) {
                    $column = Coordinate::stringFromColumnIndex($index + 1);
                    $sheet->getStyle("{$column}2:{$column}{$lastRow}")
                        ->getNumberFormat()
                        ->setFormatCode('dd/mm/yyyy');
                }
            }

            $valueIndex = array_search('valor_lancamento', $headers, true);

            if ($valueIndex !== false) {
                $column = Coordinate::stringFromColumnIndex($valueIndex + 1);
                $sheet->getStyle("{$column}2:{$column}{$lastRow}")
                    ->getNumberFormat()
                    ->setFormatCode('#,##0.00');
            }

            foreach (range(1, count($headers)) as $columnIndex) {
                $column = Coordinate::stringFromColumnIndex($columnIndex);
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }

            (new Xlsx($spreadsheet))->save($path);
        } catch (Throwable $exception) {
            throw new RuntimeException('Nao foi possivel montar a planilha Excel.', previous: $exception);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    private function isValidDate(mixed $value): bool
    {
        return is_string($value)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1
            && $value !== '0000-00-00';
    }
}
