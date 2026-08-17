import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import ReportStatusBadge from './ReportStatusBadge.vue';

describe('ReportStatusBadge', () => {
    it('renders the translated status label', () => {
        const wrapper = mount(ReportStatusBadge, { props: { status: 'ERROR' } });

        expect(wrapper.text()).toContain('Erro');
        expect(wrapper.classes()).toContain('status-badge--error');
    });
});
