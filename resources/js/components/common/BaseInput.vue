<script setup lang="ts">
defineProps<{
    id: string;
    label: string;
    modelValue: string;
    type?: string;
    placeholder?: string;
    error?: string;
}>();

defineEmits<{
    'update:modelValue': [value: string];
}>();
</script>

<template>
    <label class="field" :for="id">
        <span>{{ label }}</span>
        <input
            :id="id"
            class="field-control"
            :type="type ?? 'text'"
            :value="modelValue"
            :placeholder="placeholder"
            :aria-invalid="Boolean(error)"
            :aria-describedby="error ? `${id}-error` : undefined"
            @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
        >
        <small v-if="error" :id="`${id}-error`" class="field-error">{{ error }}</small>
    </label>
</template>
