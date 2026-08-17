<?php

namespace App\Http\Controllers;

use App\Contracts\Reports\FinancialReportRepositoryInterface;
use App\Enums\ReportStatus;
use App\Http\Requests\GenerateFinancialReportRequest;
use App\Http\Resources\FinancialReportResource;
use App\Models\FinancialReportHistory;
use App\Services\Reports\FinancialReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FinancialReportController extends Controller
{
    public function __construct(
        private readonly FinancialReportRepositoryInterface $repository,
        private readonly FinancialReportService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return FinancialReportResource::collection(
            $this->repository->paginate($request->only([
                'search',
                'competence',
                'status',
                'report_type',
                'per_page',
            ]))
        );
    }

    public function store(GenerateFinancialReportRequest $request): FinancialReportResource
    {
        $history = $this->service->generate($request->toDTO());

        return FinancialReportResource::make($history);
    }

    public function show(FinancialReportHistory $financialReport): FinancialReportResource
    {
        return FinancialReportResource::make($financialReport);
    }

    public function retry(FinancialReportHistory $financialReport): FinancialReportResource
    {
        abort_unless($financialReport->status === ReportStatus::Error, Response::HTTP_UNPROCESSABLE_ENTITY, 'Only failed reports can be retried.');

        return FinancialReportResource::make($this->service->retry($financialReport));
    }

    public function destroy(FinancialReportHistory $financialReport): Response
    {
        $this->repository->delete($financialReport);

        return response()->noContent();
    }

    public function export(FinancialReportHistory $financialReport): BinaryFileResponse
    {
        abort_unless($financialReport->status === ReportStatus::Completed, Response::HTTP_UNPROCESSABLE_ENTITY, 'Only completed reports can be exported.');
        abort_if($financialReport->file_path === null, Response::HTTP_NOT_FOUND, 'Report file was not generated.');
        abort_unless(Storage::disk('local')->exists($financialReport->file_path), Response::HTTP_NOT_FOUND, 'Report file was not found.');

        $isExcel = str_ends_with((string) $financialReport->file_path, '.xlsx');

        return response()->download(
            Storage::disk('local')->path($financialReport->file_path),
            $financialReport->file_name ?? ($isExcel ? 'relatorio.xlsx' : 'relatorio.csv'),
            ['Content-Type' => $isExcel
                ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                : 'text/csv; charset=UTF-8'],
        );
    }
}
