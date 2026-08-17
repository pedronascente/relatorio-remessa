import { computed, ref } from 'vue';
import { reportService } from '../services/reportService';
import type { FinancialReport, GenerateReportPayload } from '../types/report';

export function useReports() {
    const reports = ref<FinancialReport[]>([]);
    const loading = ref(false);
    const generating = ref(false);

    const summary = computed(() => {
        const pending = reports.value.filter((report) => report.status === 'PENDING').length;
        const completed = reports.value.filter((report) => report.status === 'COMPLETED').length;
        const processing = reports.value.filter((report) => report.status === 'PROCESSING').length;
        const errors = reports.value.filter((report) => report.status === 'ERROR').length;
        const latest = reports.value[0]?.competence ?? '-';

        return {
            total: reports.value.length,
            pending,
            completed,
            processing,
            errors,
            latest,
        };
    });

    const hasActiveReports = computed(() => reports.value.some((report) => ['PENDING', 'PROCESSING'].includes(report.status)));

    async function loadReports(options: { silent?: boolean } = {}) {
        if (!options.silent) {
            loading.value = true;
        }
        try {
            reports.value = await reportService.list();
        } finally {
            if (!options.silent) {
                loading.value = false;
            }
        }
    }

    async function generateReport(payload: GenerateReportPayload) {
        generating.value = true;
        try {
            const report = await reportService.generate(payload);
            reports.value = [report, ...reports.value];
            return report;
        } finally {
            generating.value = false;
        }
    }

    async function retryReport(id: number) {
        const updated = await reportService.retry(id);
        reports.value = reports.value.map((report) => (report.id === id ? updated : report));
        return updated;
    }

    async function removeReport(id: number) {
        await reportService.remove(id);
        reports.value = reports.value.filter((report) => report.id !== id);
    }

    return {
        reports,
        loading,
        generating,
        hasActiveReports,
        summary,
        reportTypes: reportService.getTypes(),
        loadReports,
        generateReport,
        retryReport,
        removeReport,
        exportReport: reportService.export.bind(reportService),
    };
}
