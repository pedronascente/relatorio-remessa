import type { ReportTypeOption } from '../types/report';

export const reportTypes: ReportTypeOption[] = [
    { value: 'boleto', label: 'Relatorio de boletos', description: 'Associados por forma de pagamento boleto.' },
    { value: 'cartao', label: 'Relatorio de cartao', description: 'Associados por forma de pagamento cartao.' },
    { value: 'debito', label: 'Relatorio de debito em conta', description: 'Associados por forma de pagamento debito.' },
    { value: 'delegacia', label: 'Relatorio por delegacia', description: 'Associados vinculados a delegacias.' },
    { value: 'pix', label: 'Relatorio de PIX', description: 'Associados por forma de pagamento PIX.' },
];
