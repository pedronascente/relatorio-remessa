<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { BarChart3, FileSpreadsheet, ShieldCheck } from '@lucide/vue';
import ReportDetailsModal from './ReportDetailsModal.vue';
import ReportGeneratorForm from './ReportGeneratorForm.vue';
import ReportHistoryTable from './ReportHistoryTable.vue';
import ReportSummaryCards from './ReportSummaryCards.vue';
import ToastNotification from '../common/ToastNotification.vue';
import { useReportFilters } from '../../composables/useReportFilters';
import { useReports } from '../../composables/useReports';
import { useToast } from '../../composables/useToast';
import type { FinancialReport, GenerateReportPayload } from '../../types/report';

const toast = useToast();
const {
    reports,
    loading,
    generating,
    hasActiveReports,
    summary,
    reportTypes,
    loadReports,
    generateReport,
    retryReport,
    removeReport,
    exportReport,
} = useReports();

const selectedReport = ref<FinancialReport | null>(null);
const confirmingRemoval = ref<FinancialReport | null>(null);
const removing = ref(false);
const filters = useReportFilters(reports);
let pollingTimer: number | null = null;

watch(filters.filteredReports, filters.refreshPage);

onMounted(() => {
    handleLoadReports();
});

watch(hasActiveReports, (active) => {
    if (active && pollingTimer === null) {
        pollingTimer = window.setInterval(() => handleLoadReports(true), 3000);
    }

    if (!active && pollingTimer !== null) {
        window.clearInterval(pollingTimer);
        pollingTimer = null;
    }
}, { immediate: true });

onBeforeUnmount(() => {
    if (pollingTimer !== null) {
        window.clearInterval(pollingTimer);
    }
});

async function handleGenerate(payload: GenerateReportPayload) {
    try {
        await generateReport(payload);
        filters.page.value = 1;
        toast.success('Relatorio solicitado e processado com sucesso.');
    } catch (error) {
        toast.error(error instanceof Error ? error.message : 'Nao foi possivel gerar o relatorio.');
    }
}

async function handleLoadReports(silent = false) {
    try {
        await loadReports({ silent });
    } catch {
        if (!silent) {
            toast.error('Nao foi possivel carregar o historico de relatorios.');
        }
    }
}

async function handleRetry(report: FinancialReport) {
    await retryReport(report.id);
    toast.info('Nova tentativa solicitada.');
}

async function handleExport(report: FinancialReport) {
    try {
        await exportReport(report.id);
        toast.info('Download iniciado.');
    } catch (error) {
        toast.error(error instanceof Error ? error.message : 'Exportacao nao disponivel.');
    }
}

async function confirmRemoval() {
    if (!confirmingRemoval.value) {
        return;
    }

    removing.value = true;

    try {
        await removeReport(confirmingRemoval.value.id);
        confirmingRemoval.value = null;
        toast.success('Item removido do historico.');
    } catch (error) {
        toast.error(error instanceof Error ? error.message : 'Nao foi possivel excluir o item.');
    } finally {
        removing.value = false;
    }
}
</script>

<template>
    <div class="app-shell">
        <aside class="sidebar" aria-label="Navegacao principal">
            <div class="brand">
                <FileSpreadsheet :size="28" />
                <strong>Remessas</strong>
            </div>
            <nav>
                <a class="active" href="/relatorios-remessas"><BarChart3 :size="18" /> Relatorios</a>
            </nav>
            <div class="phase-note">
                <ShieldCheck :size="18" />
                Consultas reais ativas
            </div>
        </aside>

        <main class="content">
            <header class="page-header">
                <div>
                    <nav class="breadcrumb" aria-label="Breadcrumb">Financeiro / Remessas</nav>
                    <h1>Relatorios Financeiros de Remessas</h1>
                    <p>Geracao de relatorios, acompanhamento de status e historico operacional para validacao financeira.</p>
                </div>
            </header>

            <ReportSummaryCards :summary="summary" />
            <ReportGeneratorForm :report-types="reportTypes" :generating="generating" @generate="handleGenerate" />
            <ReportHistoryTable
                :loading="loading"
                :reports="filters.paginatedReports.value"
                :total="filters.filteredReports.value.length"
                :page="filters.page.value"
                :total-pages="filters.totalPages.value"
                :filters="filters.filters.value"
                :sort="filters.sort.value"
                :competences="filters.competences.value"
                :report-types="reportTypes"
                @refresh="handleLoadReports"
                @update:page="filters.page.value = $event"
                @update:filters="filters.filters.value = $event; filters.page.value = 1"
                @sort="filters.setSort"
                @clear-filters="filters.resetFilters"
                @details="selectedReport = $event"
                @export="handleExport"
                @retry="handleRetry"
                @remove="confirmingRemoval = $event"
            />
        </main>

        <ReportDetailsModal :report="selectedReport" @close="selectedReport = null" />

        <div v-if="confirmingRemoval" class="confirm-popover" role="alertdialog" aria-label="Confirmar exclusao">
            <strong>Excluir item {{ confirmingRemoval.id }}?</strong>
            <span>A remocao afeta o historico local deste ambiente.</span>
            <div>
                <button type="button" :disabled="removing" @click="confirmingRemoval = null">Cancelar</button>
                <button type="button" class="danger" :disabled="removing" @click="confirmRemoval">
                    {{ removing ? 'Excluindo...' : 'Excluir' }}
                </button>
            </div>
        </div>

        <ToastNotification />
    </div>
</template>
