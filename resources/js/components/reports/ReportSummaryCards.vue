<script setup lang="ts">
import { AlertOctagon, CheckCircle2, Clock3, FileSpreadsheet, Loader2, CalendarRange } from '@lucide/vue';

defineProps<{
    summary: {
        total: number;
        pending: number;
        completed: number;
        processing: number;
        errors: number;
        latest: string;
    };
}>();
</script>

<template>
    <section class="summary-grid" aria-label="Indicadores dos relatorios">
        <article class="summary-card">
            <FileSpreadsheet :size="24" />
            <span>Total de relatorios</span>
            <strong>{{ summary.total }}</strong>
        </article>
        <article class="summary-card summary-card--success">
            <CheckCircle2 :size="24" />
            <span>Concluidos</span>
            <strong>{{ summary.completed }}</strong>
        </article>
        <article class="summary-card summary-card--neutral">
            <Clock3 :size="24" />
            <span>Na fila</span>
            <strong>{{ summary.pending }}</strong>
        </article>
        <article class="summary-card summary-card--warning">
            <Loader2 :size="24" />
            <span>Processando</span>
            <strong>{{ summary.processing }}</strong>
        </article>
        <article class="summary-card summary-card--danger">
            <AlertOctagon :size="24" />
            <span>Com erro</span>
            <strong>{{ summary.errors }}</strong>
        </article>
        <article class="summary-card summary-card--info">
            <CalendarRange :size="24" />
            <span>Ultima competencia</span>
            <strong>{{ summary.latest }}</strong>
        </article>
    </section>
</template>
