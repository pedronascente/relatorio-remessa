export type ReportStatus = 'PENDING' | 'PROCESSING' | 'COMPLETED' | 'ERROR';

export interface ReportTypeOption {
    value: string;
    label: string;
    description: string;
}

export interface TimelineItem {
    label: string;
    at: string;
    status: ReportStatus | 'INFO';
}

export interface FinancialReport {
    id: number;
    uuid: string;
    reportType: string;
    reportName: string;
    competence: string;
    validationDate: string;
    requestedAt: string;
    startedAt: string;
    finishedAt: string;
    requestedBy: string;
    status: ReportStatus;
    totalRecords: number | null;
    fileName: string | null;
    fileSize: number | null;
    errorMessage: string | null;
    timeline: TimelineItem[];
}

export interface GenerateReportPayload {
    reportType: string;
    competence: string;
    validationDate: string;
}

export interface ReportFiltersState {
    search: string;
    competence: string;
    status: '' | ReportStatus;
    reportType: string;
}

export type SortDirection = 'asc' | 'desc';

export interface SortState {
    key: keyof FinancialReport;
    direction: SortDirection;
}
