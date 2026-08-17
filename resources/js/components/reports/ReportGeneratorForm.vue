<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { Play } from '@lucide/vue';
import BaseButton from '../common/BaseButton.vue';
import BaseInput from '../common/BaseInput.vue';
import BaseSelect from '../common/BaseSelect.vue';
import LoadingSpinner from '../common/LoadingSpinner.vue';
import type { GenerateReportPayload, ReportTypeOption } from '../../types/report';
import { brazilianToDateInput, dateInputToBrazilian, isValidBrazilianDate, isValidCompetence } from '../../utils/date';
import { maskCompetence } from '../../utils/masks';

const props = defineProps<{
    reportTypes: ReportTypeOption[];
    generating: boolean;
}>();

const emit = defineEmits<{
    generate: [payload: GenerateReportPayload];
}>();

const touched = reactive({ competence: false, validationDate: false, reportType: false });
const form = reactive({
    competence: '07/2026',
    validationDate: '10/08/2026',
    reportType: props.reportTypes[0]?.value ?? '',
});
const validationDateInput = ref(brazilianToDateInput(form.validationDate));

const errors = computed(() => ({
    competence: !form.competence ? 'Informe a competencia.' : isValidCompetence(form.competence) ? '' : 'Use o formato MM/AAAA com mes entre 01 e 12.',
    validationDate: !form.validationDate ? 'Informe a data de validacao.' : isValidBrazilianDate(form.validationDate) ? '' : 'Informe uma data real no formato DD/MM/AAAA.',
    reportType: !form.reportType ? 'Selecione o tipo de relatorio.' : '',
}));

const canSubmit = computed(() => !props.generating && !errors.value.competence && !errors.value.validationDate && !errors.value.reportType);

watch(validationDateInput, (value) => {
    form.validationDate = dateInputToBrazilian(value);
});

function updateCompetence(value: string) {
    form.competence = maskCompetence(value);
}

function submit() {
    touched.competence = true;
    touched.validationDate = true;
    touched.reportType = true;

    if (!canSubmit.value) {
        return;
    }

    emit('generate', { ...form });
}
</script>

<template>
    <form class="panel generator-form" @submit.prevent="submit">
        <div class="panel-heading">
            <div>
                <h2>Geracao de relatorio</h2>
                <p>Parametros usados para gerar e rastrear o relatorio.</p>
            </div>
        </div>

        <div class="form-grid">
            <BaseInput
                id="competence"
                label="Competencia"
                :model-value="form.competence"
                placeholder="MM/AAAA"
                :error="touched.competence ? errors.competence : ''"
                @update:model-value="updateCompetence"
                @blur="touched.competence = true"
            />
            <label class="field" for="validation-date">
                <span>Data de validacao</span>
                <input
                    id="validation-date"
                    v-model="validationDateInput"
                    class="field-control"
                    type="date"
                    :aria-invalid="Boolean(touched.validationDate && errors.validationDate)"
                    @blur="touched.validationDate = true"
                >
                <small v-if="touched.validationDate && errors.validationDate" class="field-error">{{ errors.validationDate }}</small>
            </label>
            <BaseSelect
                id="report-type"
                v-model="form.reportType"
                label="Tipo de relatorio"
                placeholder="Selecione o relatorio"
                :options="reportTypes"
                :error="touched.reportType ? errors.reportType : ''"
                @blur="touched.reportType = true"
            />
        </div>

        <div class="form-actions">
            <BaseButton type="submit" :disabled="!canSubmit">
                <LoadingSpinner v-if="generating" />
                <Play v-else :size="18" />
                {{ generating ? 'Gerando...' : 'Gerar relatorio' }}
            </BaseButton>
        </div>
    </form>
</template>
