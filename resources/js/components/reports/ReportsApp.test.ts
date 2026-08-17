import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import ReportsApp from './ReportsApp.vue';

describe('ReportsApp', () => {
    it('renders the main reports page', async () => {
        const wrapper = mount(ReportsApp, {
            attachTo: document.body,
        });

        await new Promise((resolve) => window.setTimeout(resolve, 700));

        expect(wrapper.text()).toContain('Relatorios Financeiros de Remessas');
        expect(wrapper.text()).toContain('Historico de relatorios');
    });
});
