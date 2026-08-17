<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InspectReportIndexes extends Command
{
    protected $signature = 'reports:inspect-indexes {--tables=medicos,medicos_grupospgto,tipoassoc,novo_contas_receber,valores,novos_lancamentos}';

    protected $description = 'Lists index metadata for report tables in the external reports database.';

    public function handle(): int
    {
        $database = (string) config('database.connections.reports_database.database');
        $tables = array_values(array_filter(array_map(
            static fn (string $table): string => trim($table),
            explode(',', (string) $this->option('tables')),
        )));

        $indexes = DB::connection('reports_database')
            ->table('information_schema.statistics')
            ->select(['table_name', 'index_name', 'seq_in_index', 'column_name', 'non_unique'])
            ->where('table_schema', $database)
            ->whereIn('table_name', $tables)
            ->orderBy('table_name')
            ->orderBy('index_name')
            ->orderBy('seq_in_index')
            ->get();

        if ($indexes->isEmpty()) {
            $this->warn('No indexes found for expected report tables.');

            return self::FAILURE;
        }

        $this->table(
            ['table', 'index', 'seq', 'column', 'non_unique'],
            $indexes->map(static fn ($index): array => [
                $index->table_name,
                $index->index_name,
                $index->seq_in_index,
                $index->column_name,
                $index->non_unique,
            ])->all(),
        );

        return self::SUCCESS;
    }
}
