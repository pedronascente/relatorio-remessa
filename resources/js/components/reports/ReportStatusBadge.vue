<script setup lang="ts">
import { AlertTriangle, CheckCircle2, Clock3, Loader2 } from '@lucide/vue';
import type { ReportStatus } from '../../types/report';
import { statusLabels } from '../../utils/formatters';

defineProps<{ status: ReportStatus }>();
</script>

<template>
    <span class="status-badge" :class="`status-badge--${status.toLowerCase()}`">
        <CheckCircle2 v-if="status === 'COMPLETED'" :size="15" />
        <Loader2 v-else-if="status === 'PROCESSING'" :size="15" />
        <AlertTriangle v-else-if="status === 'ERROR'" :size="15" />
        <Clock3 v-else :size="15" />
        {{ statusLabels[status] }}
    </span>
</template>
