<?php

namespace Tests\Feature;

use App\Models\FinancialReportHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class FinancialReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_processes_and_lists_a_financial_report(): void
    {
        Storage::fake('local');

        $createResponse = $this->postJson('/api/financial-reports', [
            'report_type' => 'pix',
            'competence' => '07/2026',
            'validation_date' => '2026-07-31',
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.report_type', 'pix')
            ->assertJsonPath('data.report_name', 'Relatorio de PIX')
            ->assertJsonPath('data.status', 'COMPLETED')
            ->assertJsonPath('data.total_records', 24);

        $this->assertDatabaseHas('financial_report_histories', [
            'report_type' => 'pix',
            'report_name' => 'Relatorio de PIX',
            'competence' => '07/2026',
            'status' => 'COMPLETED',
        ]);

        $this->getJson('/api/financial-reports')
            ->assertOk()
            ->assertJsonPath('data.0.report_type', 'pix')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_it_downloads_a_completed_generated_report(): void
    {
        Storage::fake('local');

        $id = $this->postJson('/api/financial-reports', [
            'report_type' => 'delegacia',
            'competence' => '07/2026',
            'validation_date' => '2026-07-31',
        ])->json('data.id');

        $report = FinancialReportHistory::query()->findOrFail($id);

        $this->assertStringEndsWith('.xlsx', $report->file_name);
        $this->assertStringEndsWith('.xlsx', $report->file_path);

        $spreadsheet = IOFactory::load(Storage::disk('local')->path($report->file_path));
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('crm', $sheet->getCell('A1')->getValue());
        $this->assertSame('A2', $sheet->getFreezePane());
        $this->assertNotSame('', $sheet->getAutoFilter()->getRange());

        $spreadsheet->disconnectWorksheets();

        $this->get("/api/financial-reports/{$id}/export")
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_it_deletes_a_report_history(): void
    {
        Storage::fake('local');

        $id = $this->postJson('/api/financial-reports', [
            'report_type' => 'boleto',
            'competence' => '07/2026',
            'validation_date' => '2026-07-31',
        ])->json('data.id');

        $this->deleteJson("/api/financial-reports/{$id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('financial_report_histories', [
            'id' => $id,
        ]);
    }

    public function test_it_rejects_invalid_financial_report_payload(): void
    {
        $this->postJson('/api/financial-reports', [
            'report_type' => 'invalido',
            'competence' => '2026-07',
            'validation_date' => '31/07/2026',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['report_type', 'competence', 'validation_date']);
    }

    public function test_it_rejects_consolidated_report_until_a_real_rule_exists(): void
    {
        $this->postJson('/api/financial-reports', [
            'report_type' => 'consolidado',
            'competence' => '07/2026',
            'validation_date' => '2026-07-31',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['report_type']);
    }
}
