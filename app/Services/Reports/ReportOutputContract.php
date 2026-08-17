<?php

namespace App\Services\Reports;

use InvalidArgumentException;

class ReportOutputContract
{
    public const HEADERS = [
        'boleto' => [
            'crm', 'nome', 'descricao', 'residente', 'desconto_formado', 'novo_desconto_formado',
            'desconto_promocional', 'dataassociacao', 'datareassociacao', 'desconto_promocional_30',
            'desconto_promocional_75', 'desconto_promocional_50', 'desconto_crm',
            'quantidade_mensalidades_cobradas', 'dataformatura', 'socio', 'socio_amerers',
            'assoc_residencia', 'datarevalida', 'data_desconto', 'data_isento', 'isento',
            'isento_50', 'valor_lancamento',
        ],
        'cartao' => [
            'crm', 'nome', 'tipoassoc', 'descricao', 'residente', 'desconto_formado',
            'novo_desconto_formado', 'desconto_promocional', 'dataassociacao', 'datareassociacao',
            'desconto_promocional_30', 'desconto_promocional_75', 'desconto_promocional_50',
            'desconto_crm', 'quantidade_mensalidades_cobradas', 'dataformatura', 'socio',
            'socio_amerers', 'assoc_residencia', 'datarevalida', 'data_desconto', 'data_isento',
            'isento', 'isento_50', 'valor_lancamento',
        ],
        'debito' => [
            'crm', 'nome', 'descricao', 'residente', 'desconto_formado', 'novo_desconto_formado',
            'desconto_promocional', 'dataassociacao', 'datareassociacao', 'desconto_promocional_30',
            'desconto_promocional_75', 'desconto_promocional_50', 'desconto_crm',
            'quantidade_mensalidades_cobradas', 'dataformatura', 'socio', 'socio_amerers',
            'assoc_residencia', 'datarevalida', 'data_desconto', 'data_isento', 'isento',
            'isento_50', 'valor_lancamento',
        ],
        'delegacia' => [
            'crm', 'nome', 'tipoassoc', 'descricao', 'residente', 'desconto_formado',
            'novo_desconto_formado', 'desconto_promocional', 'desconto_promocional_30',
            'desconto_promocional_50', 'desconto_promocional_75', 'desconto_crm',
            'dataassociacao', 'datareassociacao', 'dataformatura', 'datarevalida',
            'data_desconto', 'data_isento', 'isento', 'isento_50', 'assoc_residencia',
            'socio_amerers', 'socio', 'quantidade_mensalidades_cobradas', 'valor_lancamento',
        ],
        'pix' => [
            'crm', 'nome', 'descricao', 'residente', 'desconto_formado', 'novo_desconto_formado',
            'desconto_promocional', 'desconto_promocional_30', 'desconto_promocional_50',
            'desconto_promocional_75', 'desconto_crm', 'dataassociacao', 'datareassociacao',
            'dataformatura', 'datarevalida', 'data_desconto', 'data_isento', 'isento',
            'isento_50', 'assoc_residencia', 'socio_amerers', 'socio',
            'quantidade_mensalidades_cobradas', 'valor_lancamento',
        ],
    ];

    public const REFERENCE_FILES = [
        'boleto' => 'referencia/relatorios/boleto.csv',
        'cartao' => 'referencia/relatorios/cartao.csv',
        'debito' => 'referencia/relatorios/debito.csv',
        'delegacia' => 'referencia/relatorios/delegacia.csv',
        'pix' => 'referencia/relatorios/pix.csv',
    ];

    public function headersFor(string $reportType): array
    {
        if (! array_key_exists($reportType, self::HEADERS)) {
            throw new InvalidArgumentException('Tipo de relatorio sem contrato de saida.');
        }

        return self::HEADERS[$reportType];
    }

    public function referencePathFor(string $reportType): string
    {
        if (! array_key_exists($reportType, self::REFERENCE_FILES)) {
            throw new InvalidArgumentException('Tipo de relatorio sem arquivo de referencia.');
        }

        return base_path(self::REFERENCE_FILES[$reportType]);
    }
}
