<script setup lang="ts">
import BaseModal from '../common/BaseModal.vue';
import ReportStatusBadge from './ReportStatusBadge.vue';
import type { FinancialReport } from '../../types/report';
import { formatFileSize, formatNumber } from '../../utils/formatters';

defineProps<{
    report: FinancialReport | null;
}>();

defineEmits<{
    close: [];
}>();
</script>

<template>
    <BaseModal :open="Boolean(report)" title="Detalhes do relatorio" @close="$emit('close')">
        <div v-if="report" class="details-grid">
            <div><span>ID</span><strong>{{ report.id }}</strong></div>
            <div><span>Relatorio</span><strong>{{ report.reportName }}</strong></div>
            <div><span>Competencia</span><strong>{{ report.competence }}</strong></div>
            <div><span>Data de validacao</span><strong>{{ report.validationDate }}</strong></div>
            <div><span>Solicitado em</span><strong>{{ report.requestedAt }}</strong></div>
            <div><span>Inicio</span><strong>{{ report.startedAt || '-' }}</strong></div>
            <div><span>Fim</span><strong>{{ report.finishedAt || '-' }}</strong></div>
            <div><span>Usuario</span><strong>{{ report.requestedBy }}</strong></div>
            <div><span>Status</span><ReportStatusBadge :status="report.status" /></div>
            <div><span>Registros</span><strong>{{ formatNumber(report.totalRecords) }}</strong></div>
            <div><span>Arquivo</span><strong>{{ report.fileName ?? '-' }}</strong></div>
            <div><span>Tamanho</span><strong>{{ formatFileSize(report.fileSize) }}</strong></div>
        </div>

        <p v-if="report?.errorMessage" class="error-box">{{ report.errorMessage }}</p>

        <section v-if="report" class="timeline">
            <h3>Linha do tempo</h3>
            <ol>
                <li v-for="item in report.timeline" :key="`${item.label}-${item.at}`">
                    <span>{{ item.at }}</span>
                    <strong>{{ item.label }}</strong>
                </li>
            </ol>
        </section>
    </BaseModal>
</template>
