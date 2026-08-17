<script setup lang="ts">
import { ArrowDown, ArrowUp, ChevronLeft, ChevronRight, RefreshCw } from '@lucide/vue';
import BaseButton from '../common/BaseButton.vue';
import LoadingSpinner from '../common/LoadingSpinner.vue';
import ReportActionsMenu from './ReportActionsMenu.vue';
import ReportEmptyState from './ReportEmptyState.vue';
import ReportFilters from './ReportFilters.vue';
import ReportStatusBadge from './ReportStatusBadge.vue';
import type { FinancialReport, ReportFiltersState, ReportTypeOption, SortState } from '../../types/report';
import { formatFileSize, formatNumber } from '../../utils/formatters';

defineProps<{
    loading: boolean;
    reports: FinancialReport[];
    total: number;
    page: number;
    totalPages: number;
    filters: ReportFiltersState;
    sort: SortState;
    competences: string[];
    reportTypes: ReportTypeOption[];
}>();

const emit = defineEmits<{
    refresh: [];
    'update:page': [page: number];
    'update:filters': [filters: ReportFiltersState];
    sort: [key: keyof FinancialReport];
    clearFilters: [];
    details: [report: FinancialReport];
    export: [report: FinancialReport];
    retry: [report: FinancialReport];
    remove: [report: FinancialReport];
}>();

const columns: { key: keyof FinancialReport; label: string }[] = [
    { key: 'id', label: 'ID' },
    { key: 'reportName', label: 'Nome do relatorio' },
    { key: 'competence', label: 'Competencia' },
    { key: 'validationDate', label: 'Validacao' },
    { key: 'requestedAt', label: 'Solicitacao' },
    { key: 'requestedBy', label: 'Usuario' },
    { key: 'status', label: 'Status' },
    { key: 'startedAt', label: 'Andamento' },
    { key: 'totalRecords', label: 'Registros' },
    { key: 'fileSize', label: 'Tamanho' },
];

function progressLabel(report: FinancialReport): string {
    if (report.status === 'PENDING') {
        return 'Aguardando worker';
    }

    if (report.status === 'PROCESSING') {
        return report.startedAt ? `Em execucao desde ${report.startedAt}` : 'Em execucao';
    }

    if (report.status === 'COMPLETED') {
        return report.finishedAt ? `Finalizado em ${report.finishedAt}` : 'Finalizado';
    }

    return report.finishedAt ? `Falhou em ${report.finishedAt}` : 'Falhou';
}
</script>

<template>
    <section class="panel history-panel">
        <div class="panel-heading">
            <div>
                <h2>Historico de relatorios</h2>
                <p>{{ total }} registros encontrados no historico.</p>
                <p v-if="reports.some((report) => ['PENDING', 'PROCESSING'].includes(report.status))" class="polling-note">
                    Existem relatorios ativos. A lista atualiza automaticamente a cada 3 segundos.
                </p>
            </div>
            <BaseButton variant="secondary" title="Atualizar historico" @click="$emit('refresh')">
                <RefreshCw :size="18" />
                Atualizar
            </BaseButton>
        </div>

        <ReportFilters
            :filters="filters"
            :competences="competences"
            :report-types="reportTypes"
            @update:filters="$emit('update:filters', $event)"
            @clear="$emit('clearFilters')"
        />

        <div v-if="loading" class="table-loading">
            <LoadingSpinner />
            Carregando historico...
        </div>

        <div v-else-if="reports.length" class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th v-for="column in columns" :key="column.key">
                            <button type="button" class="sort-button" @click="$emit('sort', column.key)">
                                {{ column.label }}
                                <ArrowUp v-if="sort.key === column.key && sort.direction === 'asc'" :size="14" /><ArrowDown v-if="sort.key === column.key && sort.direction === 'desc'" :size="14" />
                            </button>
                        </th>
                        <th>Acoes</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="report in reports" :key="report.uuid">
                        <td data-label="ID">{{ report.id }}</td>
                        <td data-label="Relatorio">{{ report.reportName }}</td>
                        <td data-label="Competencia">{{ report.competence }}</td>
                        <td data-label="Validacao">{{ report.validationDate }}</td>
                        <td data-label="Solicitacao">{{ report.requestedAt }}</td>
                        <td data-label="Usuario">{{ report.requestedBy }}</td>
                        <td data-label="Status"><ReportStatusBadge :status="report.status" /></td>
                        <td data-label="Andamento">{{ progressLabel(report) }}</td>
                        <td data-label="Registros">{{ formatNumber(report.totalRecords) }}</td>
                        <td data-label="Tamanho">{{ formatFileSize(report.fileSize) }}</td>
                        <td data-label="Acoes">
                            <ReportActionsMenu
                                :report="report"
                                @details="$emit('details', $event)"
                                @export="$emit('export', $event)"
                                @retry="$emit('retry', $event)"
                                @remove="$emit('remove', $event)"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <ReportEmptyState v-else />

        <footer class="pagination">
            <span>Pagina {{ page }} de {{ totalPages }}</span>
            <div>
                <BaseButton variant="secondary" :disabled="page <= 1" title="Pagina anterior" @click="$emit('update:page', page - 1)">
                    <ChevronLeft :size="18" />
                </BaseButton>
                <BaseButton variant="secondary" :disabled="page >= totalPages" title="Proxima pagina" @click="$emit('update:page', page + 1)">
                    <ChevronRight :size="18" />
                </BaseButton>
            </div>
        </footer>
    </section>
</template>

