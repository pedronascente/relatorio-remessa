import { reportTypes } from '../constants/reportTypes';
import type { FinancialReport, GenerateReportPayload, ReportTypeOption } from '../types/report';
import { brazilianToIsoDate, isoDateTimeToBrazilian, isoDateToBrazilian } from '../utils/date';
import axios from 'axios';

interface ApiFinancialReport {
    id: number;
    uuid: string;
    report_type: string;
    report_name: string;
    competence: string;
    validation_date: string | null;
    status: FinancialReport['status'];
    requested_by: number | string | null;
    requested_at: string | null;
    started_at: string | null;
    finished_at: string | null;
    file_name: string | null;
    file_size: number | null;
    total_records: number | null;
    error_message: string | null;
}

interface ApiCollection<T> {
    data: T[];
}

function fromApi(report: ApiFinancialReport): FinancialReport {
    const requestedAt = isoDateTimeToBrazilian(report.requested_at);
    const startedAt = isoDateTimeToBrazilian(report.started_at);
    const finishedAt = isoDateTimeToBrazilian(report.finished_at);

    return {
        id: report.id,
        uuid: report.uuid,
        reportType: report.report_type,
        reportName: report.report_name,
        competence: report.competence,
        validationDate: isoDateToBrazilian(report.validation_date),
        requestedAt,
        startedAt,
        finishedAt,
        requestedBy: report.requested_by ? `Usuario ${report.requested_by}` : 'Sistema',
        status: report.status,
        totalRecords: report.total_records,
        fileName: report.file_name,
        fileSize: report.file_size,
        errorMessage: report.error_message,
        timeline: [
            { label: 'Solicitado', at: requestedAt || '-', status: 'INFO' },
            ...(startedAt ? [{ label: 'Processamento iniciado', at: startedAt, status: 'PROCESSING' as const }] : []),
            ...(finishedAt ? [{ label: 'Processamento finalizado', at: finishedAt, status: report.status }] : []),
        ],
    };
}

class ReportService {
    async list(): Promise<FinancialReport[]> {
        const response = await axios.get<ApiCollection<ApiFinancialReport>>('/api/financial-reports');
        return response.data.data.map(fromApi);
    }

    getTypes(): ReportTypeOption[] {
        return reportTypes;
    }

    async generate(payload: GenerateReportPayload): Promise<FinancialReport> {
        const response = await axios.post<{ data: ApiFinancialReport }>('/api/financial-reports', {
            report_type: payload.reportType,
            competence: payload.competence,
            validation_date: brazilianToIsoDate(payload.validationDate),
        });

        return fromApi(response.data.data);
    }

    async retry(reportId: number): Promise<FinancialReport> {
        const response = await axios.patch<{ data: ApiFinancialReport }>(`/api/financial-reports/${reportId}/retry`);
        return fromApi(response.data.data);
    }

    async remove(reportId: number): Promise<void> {
        await axios.delete(`/api/financial-reports/${reportId}`);
    }

    async export(reportId: number): Promise<void> {
        const response = await axios.get<Blob>(`/api/financial-reports/${reportId}/export`, {
            responseType: 'blob',
        });
        const contentDisposition = response.headers['content-disposition'];
        const fileName = contentDisposition?.match(/filename="?([^";]+)"?/)?.[1] ?? `relatorio-${reportId}.xlsx`;
        const url = window.URL.createObjectURL(response.data);
        const link = document.createElement('a');
        link.href = url;
        link.download = fileName;
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
    }
}

export const reportService = new ReportService();
