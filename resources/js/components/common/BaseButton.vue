<script setup lang="ts">
withDefaults(defineProps<{
    type?: 'button' | 'submit';
    variant?: 'primary' | 'secondary' | 'danger' | 'ghost';
    disabled?: boolean;
    title?: string;
}>(), {
    type: 'button',
    variant: 'primary',
    disabled: false,
    title: '',
});
</script>

<template>
    <button class="base-button" :class="`base-button--${variant}`" :type="type" :disabled="disabled" :title="title">
        <slot />
    </button>
</template>
