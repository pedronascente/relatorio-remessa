import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import ReportGeneratorForm from './ReportGeneratorForm.vue';
import { reportTypes } from '../../constants/reportTypes';

describe('ReportGeneratorForm', () => {
    it('keeps the generate button disabled for invalid competence', async () => {
        const wrapper = mount(ReportGeneratorForm, {
            props: { reportTypes, generating: false },
        });

        await wrapper.find('#competence').setValue('13/2026');

        expect(wrapper.find('button[type="submit"]').attributes('disabled')).toBeDefined();
    });

    it('emits generate when fields are valid', async () => {
        const wrapper = mount(ReportGeneratorForm, {
            props: { reportTypes, generating: false },
        });

        await wrapper.find('form').trigger('submit.prevent');

        expect(wrapper.emitted('generate')).toBeTruthy();
    });
});
