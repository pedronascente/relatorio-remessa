import { ref } from 'vue';
import { describe, expect, it } from 'vitest';
import { useReportFilters } from './useReportFilters';
import type { FinancialReport } from '../types/report';

function makeReport(id: number, competence: string, requestedAt: string): FinancialReport {
    return {
        id,
        uuid: `test-${id}`,
        reportType: 'boleto',
        reportName: `Relatorio ${id}`,
        competence,
        validationDate: '10/08/2026',
        requestedAt,
        startedAt: requestedAt,
        finishedAt: requestedAt,
        requestedBy: 'Teste',
        status: 'COMPLETED',
        totalRecords: id,
        fileName: null,
        fileSize: null,
        errorMessage: null,
        timeline: [],
    };
}

describe('useReportFilters', () => {
    it('sorts Brazilian date strings chronologically', () => {
        const reports = ref([
            makeReport(1, '07/2026', '31/07/2026 18:00'),
            makeReport(2, '08/2026', '01/08/2026 09:00'),
        ]);
        const filters = useReportFilters(reports);

        filters.setSort('requestedAt');

        expect(filters.paginatedReports.value.map((report) => report.id)).toEqual([1, 2]);
    });

    it('sorts competences by year and month', () => {
        const reports = ref([
            makeReport(1, '12/2025', '31/07/2026 18:00'),
            makeReport(2, '01/2026', '01/08/2026 09:00'),
        ]);
        const filters = useReportFilters(reports);

        expect(filters.competences.value).toEqual(['01/2026', '12/2025']);
    });
});
