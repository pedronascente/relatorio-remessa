import { computed, ref } from 'vue';
import type { FinancialReport, ReportFiltersState, SortState } from '../types/report';
import { parseBrazilianDateTimeToTimestamp, parseBrazilianDateToTimestamp, parseCompetenceToNumber } from '../utils/date';

function getSortValue(report: FinancialReport, key: keyof FinancialReport): string | number {
    if (key === 'requestedAt') {
        return parseBrazilianDateTimeToTimestamp(report.requestedAt);
    }

    if (key === 'validationDate') {
        return parseBrazilianDateToTimestamp(report.validationDate);
    }

    if (key === 'competence') {
        return parseCompetenceToNumber(report.competence);
    }

    if (key === 'id' || key === 'totalRecords' || key === 'fileSize') {
        return Number(report[key] ?? -1);
    }

    return String(report[key] ?? '').toLowerCase();
}

export function useReportFilters(reports: { value: FinancialReport[] }) {
    const filters = ref<ReportFiltersState>({
        search: '',
        competence: '',
        status: '',
        reportType: '',
    });
    const sort = ref<SortState>({ key: 'requestedAt', direction: 'desc' });
    const page = ref(1);
    const perPage = ref(6);

    const filteredReports = computed(() => {
        const term = filters.value.search.toLowerCase().trim();

        return reports.value
            .filter((report) => !term || `${report.id} ${report.reportName} ${report.requestedBy}`.toLowerCase().includes(term))
            .filter((report) => !filters.value.competence || report.competence === filters.value.competence)
            .filter((report) => !filters.value.status || report.status === filters.value.status)
            .filter((report) => !filters.value.reportType || report.reportType === filters.value.reportType)
            .sort((a, b) => {
                const first = getSortValue(a, sort.value.key);
                const second = getSortValue(b, sort.value.key);
                const comparison = typeof first === 'number' && typeof second === 'number'
                    ? first - second
                    : String(first).localeCompare(String(second), 'pt-BR', { numeric: true });
                return sort.value.direction === 'asc' ? comparison : -comparison;
            });
    });

    const totalPages = computed(() => Math.max(1, Math.ceil(filteredReports.value.length / perPage.value)));
    const paginatedReports = computed(() => {
        const start = (page.value - 1) * perPage.value;
        return filteredReports.value.slice(start, start + perPage.value);
    });
    const competences = computed(() => Array.from(new Set(reports.value.map((report) => report.competence)))
        .sort((a, b) => parseCompetenceToNumber(b) - parseCompetenceToNumber(a)));

    function setSort(key: keyof FinancialReport) {
        if (sort.value.key === key) {
            sort.value.direction = sort.value.direction === 'asc' ? 'desc' : 'asc';
            return;
        }

        sort.value = { key, direction: 'asc' };
    }

    function resetFilters() {
        filters.value = { search: '', competence: '', status: '', reportType: '' };
        page.value = 1;
    }

    function refreshPage() {
        if (page.value > totalPages.value) {
            page.value = totalPages.value;
        }
    }

    return {
        filters,
        sort,
        page,
        perPage,
        competences,
        filteredReports,
        paginatedReports,
        totalPages,
        setSort,
        resetFilters,
        refreshPage,
    };
}
