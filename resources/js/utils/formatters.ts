import type { ReportStatus } from '../types/report';

export const statusLabels: Record<ReportStatus, string> = {
    PENDING: 'Pendente',
    PROCESSING: 'Processando',
    COMPLETED: 'Concluido',
    ERROR: 'Erro',
};

export function formatFileSize(bytes: number | null): string {
    if (!bytes) {
        return '-';
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

export function formatNumber(value: number | null): string {
    if (value === null) {
        return '-';
    }

    return new Intl.NumberFormat('pt-BR').format(value);
}
