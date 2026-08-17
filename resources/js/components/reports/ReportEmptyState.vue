<script setup lang="ts">
import { FileSearch } from '@lucide/vue';
</script>

<template>
    <div class="empty-state">
        <FileSearch :size="42" />
        <h3>Nenhum relatorio encontrado</h3>
        <p>Ajuste os filtros ou gere um novo relatorio para popular o historico.</p>
    </div>
</template>
