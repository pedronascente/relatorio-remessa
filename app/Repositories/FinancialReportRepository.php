<?php

namespace App\Repositories;

use App\Contracts\Reports\FinancialReportRepositoryInterface;
use App\DTOs\Reports\GenerateFinancialReportDTO;
use App\Enums\ReportStatus;
use App\Models\FinancialReportHistory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class FinancialReportRepository implements FinancialReportRepositoryInterface
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        return FinancialReportHistory::query()
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('report_name', 'like', "%{$search}%")
                        ->orWhere('report_type', 'like', "%{$search}%")
                        ->orWhere('id', $search);
                });
            })
            ->when($filters['competence'] ?? null, fn ($query, string $competence) => $query->where('competence', $competence))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['report_type'] ?? null, fn ($query, string $reportType) => $query->where('report_type', $reportType))
            ->latest('requested_at')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function createPending(GenerateFinancialReportDTO $payload): FinancialReportHistory
    {
        return FinancialReportHistory::create([
            'uuid' => (string) Str::uuid(),
            'report_type' => $payload->reportType,
            'report_name' => $this->reportName($payload->reportType),
            'competence' => $payload->competence,
            'validation_date' => $payload->validationDate,
            'status' => ReportStatus::Pending,
            'requested_by' => $payload->requestedBy,
            'requested_at' => now(),
            'parameters' => [
                'report_type' => $payload->reportType,
                'competence' => $payload->competence,
                'validation_date' => $payload->validationDate->toDateString(),
            ],
        ]);
    }

    public function findById(int $id): ?FinancialReportHistory
    {
        return FinancialReportHistory::find($id);
    }

    private function reportName(string $reportType): string
    {
        return match ($reportType) {
            'boleto' => 'Relatorio de boletos',
            'cartao' => 'Relatorio de cartao',
            'debito' => 'Relatorio de debito em conta',
            'delegacia' => 'Relatorio por delegacia',
            'pix' => 'Relatorio de PIX',
            default => $reportType,
        };
    }

    public function delete(FinancialReportHistory $history): void
    {
        $history->delete();
    }
}
