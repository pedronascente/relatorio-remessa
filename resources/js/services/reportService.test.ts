import { beforeEach, describe, expect, it, vi } from 'vitest';
import { reportService } from './reportService';
import axios from 'axios';

vi.mock('axios');

const mockedAxios = vi.mocked(axios);

const apiReport = {
    id: 10,
    uuid: 'real-10-boleto',
    report_type: 'boleto',
    report_name: 'Relatorio de boletos',
    competence: '08/2026',
    validation_date: '2026-09-10',
    requested_by: 1,
    requested_at: '2026-07-31T12:00:00.000000Z',
    started_at: '2026-07-31T12:00:01.000000Z',
    finished_at: '2026-07-31T12:00:02.000000Z',
    status: 'COMPLETED',
    total_records: 1265,
    file_name: 'boleto_082026.csv',
    file_size: 12345,
    error_message: null,
};

describe('reportService', () => {
    beforeEach(() => {
        vi.clearAllMocks();
    });

    it('lists and generates reports through the API only', async () => {
        mockedAxios.get.mockResolvedValueOnce({ data: { data: [apiReport] } });
        mockedAxios.post.mockResolvedValueOnce({ data: { data: apiReport } });

        const before = await reportService.list();
        const generated = await reportService.generate({
            reportType: 'boleto',
            competence: '08/2026',
            validationDate: '10/09/2026',
        });

        expect(generated.status).toBe('COMPLETED');
        expect(before[0].competence).toBe('08/2026');
        expect(mockedAxios.post).toHaveBeenCalledWith('/api/financial-reports', {
            report_type: 'boleto',
            competence: '08/2026',
            validation_date: '2026-09-10',
        });
    });

    it('propagates API errors instead of returning mock reports', async () => {
        mockedAxios.get.mockRejectedValueOnce(new Error('network'));

        await expect(reportService.list()).rejects.toThrow('network');
    });

    it('exports completed reports through the API', async () => {
        const blob = new Blob(['xlsx']);
        mockedAxios.get.mockResolvedValueOnce({
            data: blob,
            headers: { 'content-disposition': 'attachment; filename="boleto_082026.xlsx"' },
        });

        const createObjectURL = vi.spyOn(window.URL, 'createObjectURL').mockReturnValue('blob:relatorio');
        const revokeObjectURL = vi.spyOn(window.URL, 'revokeObjectURL').mockImplementation(() => {});
        const click = vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(() => {});

        await expect(reportService.export(10)).resolves.toBeUndefined();

        expect(mockedAxios.get).toHaveBeenCalledWith('/api/financial-reports/10/export', {
            responseType: 'blob',
        });
        expect(click).toHaveBeenCalled();

        createObjectURL.mockRestore();
        revokeObjectURL.mockRestore();
        click.mockRestore();
    });
});
