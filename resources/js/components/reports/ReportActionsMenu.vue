<script setup lang="ts">
import { Download, Eye, RefreshCw, Trash2 } from '@lucide/vue';
import BaseButton from '../common/BaseButton.vue';
import type { FinancialReport } from '../../types/report';

defineProps<{ report: FinancialReport }>();

defineEmits<{
    details: [report: FinancialReport];
    export: [report: FinancialReport];
    retry: [report: FinancialReport];
    remove: [report: FinancialReport];
}>();
</script>

<template>
    <div class="row-actions">
        <BaseButton variant="ghost" title="Visualizar detalhes" @click="$emit('details', report)">
            <Eye :size="17" />
        </BaseButton>
        <BaseButton v-if="report.status === 'COMPLETED'" variant="ghost" title="Exportar relatorio" @click="$emit('export', report)">
            <Download :size="17" />
        </BaseButton>
        <BaseButton v-if="report.status === 'ERROR'" variant="ghost" title="Tentar novamente" @click="$emit('retry', report)">
            <RefreshCw :size="17" />
        </BaseButton>
        <BaseButton variant="ghost" title="Excluir do historico" @click="$emit('remove', report)">
            <Trash2 :size="17" />
        </BaseButton>
    </div>
</template>
