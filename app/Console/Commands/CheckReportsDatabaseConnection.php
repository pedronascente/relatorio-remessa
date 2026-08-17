<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class CheckReportsDatabaseConnection extends Command
{
    protected $signature = 'reports:check-connection {--tables=medicos,medicos_grupospgto,tipoassoc,novo_contas_receber,valores,novos_lancamentos}';

    protected $description = 'Checks the external reports database connection without changing financial data.';

    public function handle(): int
    {
        $database = (string) config('database.connections.reports_database.database');

        if ($database === '') {
            $this->error('REPORTS_DB_DATABASE is not configured.');

            return self::FAILURE;
        }

        try {
            DB::connection('reports_database')->selectOne('SELECT 1 AS ok');
            $this->info('reports_database connection: OK');

            $missingTables = $this->missingTables($database, $this->tables());

            if ($missingTables !== []) {
                $this->warn('Missing expected tables: ' . implode(', ', $missingTables));
                $locations = $this->tableLocations($missingTables);

                if ($locations !== []) {
                    $this->line('Found missing table names in other schemas:');

                    foreach ($locations as $location) {
                        $this->line(sprintf('- %s.%s', $location->table_schema, $location->table_name));
                    }
                }

                return self::FAILURE;
            }

            $this->info('Expected tables: OK');

            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('reports_database connection failed. Check REPORTS_DB_* credentials, network and read permissions.');

            return self::FAILURE;
        }
    }

    private function tables(): array
    {
        return array_values(array_filter(array_map(
            static fn (string $table): string => trim($table),
            explode(',', (string) $this->option('tables')),
        )));
    }

    private function missingTables(string $database, array $tables): array
    {
        if ($tables === []) {
            return [];
        }

        $found = DB::connection('reports_database')
            ->table('information_schema.tables')
            ->where('table_schema', $database)
            ->whereIn('table_name', $tables)
            ->pluck('table_name')
            ->all();

        return array_values(array_diff($tables, $found));
    }

    private function tableLocations(array $tables): array
    {
        return DB::connection('reports_database')
            ->table('information_schema.tables')
            ->select(['table_schema', 'table_name'])
            ->whereNotIn('table_schema', ['information_schema', 'mysql', 'performance_schema', 'sys'])
            ->whereIn('table_name', $tables)
            ->orderBy('table_schema')
            ->orderBy('table_name')
            ->get()
            ->all();
    }
}
