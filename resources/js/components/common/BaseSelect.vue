<script setup lang="ts">
defineProps<{
    id: string;
    label: string;
    modelValue: string;
    options: { value: string; label: string }[];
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
        <select
            :id="id"
            class="field-control"
            :value="modelValue"
            :aria-invalid="Boolean(error)"
            :aria-describedby="error ? `${id}-error` : undefined"
            @change="$emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
        >
            <option value="">{{ placeholder ?? 'Selecione' }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value">
                {{ option.label }}
            </option>
        </select>
        <small v-if="error" :id="`${id}-error`" class="field-error">{{ error }}</small>
    </label>
</template>
