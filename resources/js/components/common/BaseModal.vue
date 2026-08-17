<script setup lang="ts">
defineProps<{
    open: boolean;
    title: string;
}>();

defineEmits<{
    close: [];
}>();
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="modal-backdrop" role="presentation" @click.self="$emit('close')">
            <section class="modal-panel" role="dialog" aria-modal="true" :aria-label="title" tabindex="-1">
                <header class="modal-header">
                    <h2>{{ title }}</h2>
                    <button class="icon-button" type="button" title="Fechar" @click="$emit('close')">x</button>
                </header>
                <slot />
            </section>
        </div>
    </Teleport>
</template>
