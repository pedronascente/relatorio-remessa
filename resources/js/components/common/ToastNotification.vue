<script setup lang="ts">
import { AlertCircle, CheckCircle2, Info, X } from '@lucide/vue';
import { useToast } from '../../composables/useToast';

const { toasts, dismiss } = useToast();
</script>

<template>
    <div class="toast-region" aria-live="polite">
        <article v-for="toast in toasts" :key="toast.id" class="toast" :class="`toast--${toast.type}`">
            <CheckCircle2 v-if="toast.type === 'success'" :size="18" />
            <AlertCircle v-else-if="toast.type === 'error'" :size="18" />
            <Info v-else :size="18" />
            <span>{{ toast.message }}</span>
            <button class="icon-button icon-button--tiny" type="button" title="Dispensar" @click="dismiss(toast.id)">
                <X :size="14" />
            </button>
        </article>
    </div>
</template>
