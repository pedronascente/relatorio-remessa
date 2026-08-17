<script setup lang="ts">
import { RotateCcw, Search } from '@lucide/vue';
import BaseButton from '../common/BaseButton.vue';
import BaseInput from '../common/BaseInput.vue';
import BaseSelect from '../common/BaseSelect.vue';
import type { ReportFiltersState, ReportStatus, ReportTypeOption } from '../../types/report';

defineProps<{
    filters: ReportFiltersState;
    competences: string[];
    reportTypes: ReportTypeOption[];
}>();

const emit = defineEmits<{
    'update:filters': [filters: ReportFiltersState];
    clear: [];
}>();

const statuses: { value: ReportStatus; label: string }[] = [
    { value: 'PENDING', label: 'Pendente' },
    { value: 'PROCESSING', label: 'Processando' },
    { value: 'COMPLETED', label: 'Concluido' },
    { value: 'ERROR', label: 'Erro' },
];

function patch(filters: ReportFiltersState, key: keyof ReportFiltersState, value: string) {
    emit('update:filters', { ...filters, [key]: value });
}
</script>

<template>
    <div class="filters-bar">
        <BaseInput
            id="search"
            label="Pesquisa"
            :model-value="filters.search"
            placeholder="ID, relatorio ou usuario"
            @update:model-value="patch(filters, 'search', $event)"
        />
        <BaseSelect
            id="filter-competence"
            label="Competencia"
            :model-value="filters.competence"
            :options="competences.map((item) => ({ value: item, label: item }))"
            placeholder="Todas"
            @update:model-value="patch(filters, 'competence', $event)"
        />
        <BaseSelect
            id="filter-status"
            label="Status"
            :model-value="filters.status"
            :options="statuses"
            placeholder="Todos"
            @update:model-value="patch(filters, 'status', $event)"
        />
        <BaseSelect
            id="filter-report-type"
            label="Relatorio"
            :model-value="filters.reportType"
            :options="reportTypes"
            placeholder="Todos"
            @update:model-value="patch(filters, 'reportType', $event)"
        />
        <BaseButton variant="secondary" title="Limpar filtros" @click="emit('clear')">
            <RotateCcw :size="18" />
            Limpar
        </BaseButton>
        <span class="search-hint"><Search :size="16" /> Filtros locais</span>
    </div>
</template>
