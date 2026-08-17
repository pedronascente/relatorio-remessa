<?php

namespace App\Jobs;

use App\Enums\ReportStatus;
use App\Models\FinancialReportHistory;
use App\Services\Reports\ExcelReportGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class GenerateFinancialReportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly int $historyId,
    ) {
    }

    public function handle(ExcelReportGenerator $generator): void
    {
        $history = FinancialReportHistory::query()->find($this->historyId);

        if ($history === null) {
            return;
        }

        $history->forceFill([
            'status' => ReportStatus::Processing,
            'started_at' => now(),
            'error_message' => null,
        ])->save();

        try {
            $generatedFile = $generator->generate($history);

            $history->forceFill([
                'status' => ReportStatus::Completed,
                'finished_at' => now(),
                'file_name' => $generatedFile->fileName,
                'file_path' => $generatedFile->filePath,
                'file_size' => $generatedFile->fileSize,
                'total_records' => $generatedFile->totalRecords,
            ])->save();
        } catch (Throwable $exception) {
            Log::error('Financial report generation failed.', [
                'history_id' => $history->id,
                'report_type' => $history->report_type,
                'exception' => $exception::class,
            ]);

            $history->forceFill([
                'status' => ReportStatus::Error,
                'finished_at' => now(),
                'error_message' => 'Nao foi possivel gerar o relatorio. Verifique os parametros e a conexao configurada.',
            ])->save();
        }
    }
}
