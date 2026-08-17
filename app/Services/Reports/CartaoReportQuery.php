<?php

namespace App\Services\Reports;

use App\DTOs\Reports\ReportQueryParametersDTO;
use Illuminate\Support\Facades\DB;

class CartaoReportQuery
{
    public function rows(ReportQueryParametersDTO $parameters, ?int $limit = null): array
    {
        return DB::connection('reports_database')->select($this->sql($limit), [
            'competence_last_launch' => $parameters->competenceKey,
            'validation_date_formed_49' => $parameters->validationDate->toDateString(),
            'validation_date_formed_37' => $parameters->validationDate->toDateString(),
            'competence_end_date_resident' => $parameters->competenceEndDate->toDateString(),
            'competence_end_date_association_filter' => $parameters->competenceEndDate->toDateString(),
            'competence_end_date_association' => $parameters->competenceEndDate->toDateString(),
            'competence_end_date_reassociation' => $parameters->competenceEndDate->toDateString(),
            'competence_end_date_retention' => $parameters->competenceEndDate->toDateString(),
            'formed_discount_limit_date' => $parameters->formedDiscountLimitDate->toDateString(),
        ]);
    }

    private function sql(?int $limit = null): string
    {
        $timeoutMs = max((int) config('reports.query_timeout_ms', 60000), 1000);
        $limitClause = $limit !== null ? ' LIMIT ' . max($limit, 1) : '';

        return <<<SQL
SELECT /*+ MAX_EXECUTION_TIME({$timeoutMs}) */
    medicos.crm,
    medicos.nome,
    medicos.codtipoassociado AS tipoassoc,
    tipoassoc.descricao,
    IF(medicos.residente = 1 AND medicos.datafimresidente >= :competence_end_date_resident, 1, 0) AS residente,
    IF(
        medicos.dataassociacao < :formed_discount_limit_date
        AND medicos.dataformatura >= DATE_SUB(:validation_date_formed_49, INTERVAL 49 MONTH),
        1, 0
    ) AS desconto_formado,
    IF(
        medicos.dataformatura >= DATE_SUB(:validation_date_formed_37, INTERVAL 37 MONTH),
        1, 0
    ) AS novo_desconto_formado,
    medicos.desconto_25_porcento AS desconto_promocional,
    medicos.dataassociacao,
    medicos.datareassociacao,
    medicos.desconto_promocional_30,
    medicos.desconto_promocional_75,
    medicos.desconto_promocional_50,
    medicos.desconto_crm,
    (
        SELECT COUNT(*)
        FROM novo_contas_receber ncr FORCE INDEX (idx_ncr_crm_tipo_datager)
        INNER JOIN valores v
            ON v.valor = ncr.valor
           AND v.id = 23
        WHERE ncr.crm = medicos.crm
          AND ncr.tipo = 'M'
          AND ncr.data_geracao > '2019-01-04'
    ) AS quantidade_mensalidades_cobradas,
    medicos.dataformatura,
    tipoassoc.socio AS socio,
    medicos.socio_amerers,
    medicos.assoc_residencia,
    medicos.datarevalida,
    medicos.data_desconto,
    medicos.data_isento,
    medicos.isento,
    medicos.isento_50,
    (
        SELECT nl.valor
        FROM novos_lancamentos nl FORCE INDEX (crm)
        WHERE nl.crm = medicos.crm
          AND nl.competencia = :competence_last_launch
        ORDER BY nl.id DESC
        LIMIT 1
    ) AS valor_lancamento
FROM (
    SELECT DISTINCT crm
    FROM medicos_grupospgto FORCE INDEX (idx_mgp_grupo_fpgto)
    WHERE ref_grupo = 1
      AND ref_forma_pgto = 3
) AS pagamento
INNER JOIN medicos FORCE INDEX (crm)
    ON medicos.crm = pagamento.crm
INNER JOIN tipoassoc
    ON tipoassoc.codtipoassoc = medicos.codtipoassociado
WHERE
    (tipoassoc.socio = 1 OR medicos.socio_amerers = 1)
    AND medicos.dataassociacao <= :competence_end_date_association_filter
    AND tipoassoc.percentual_mens > 0
    AND (
        tipoassoc.socio = 1
        AND (
            (
                medicos.dataassociacao <= :competence_end_date_association
                AND (
                    medicos.datareassociacao = '0000-00-00'
                    OR medicos.datareassociacao = ''
                    OR medicos.datareassociacao IS NULL
                )
            )
            OR
            (
                medicos.datareassociacao <= :competence_end_date_reassociation
                AND medicos.datareassociacao IS NOT NULL
                AND medicos.datareassociacao <> '0000-00-00'
                AND medicos.datareassociacao <> ''
            )
        )
    )
    AND (
        (
            medicos.em_retencao = 1
            AND DATE_ADD(medicos.data_retencao, INTERVAL 6 MONTH) <= :competence_end_date_retention
        )
        OR medicos.em_retencao = 0
    )
{$limitClause}
SQL;
    }
}
