SELECT DISTINCT 
    medicos.crm,
    medicos.nome,
    tipoassoc.descricao,

    IF(
        medicos.residente = 1 
        AND medicos.datafimresidente >= '2026-05-31',  -- esta data é alterado pela data de vencimento
        1, 0
    ) AS residente,

    IF(
        medicos.dataassociacao < '2025-08-06'
        AND medicos.dataformatura >= DATE_SUB('2026-05-10', INTERVAL 49 MONTH),
        1, 0
    ) AS desconto_formado,

    IF(
        medicos.dataformatura >= DATE_SUB('2026-05-10', INTERVAL 37 MONTH),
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
        FROM novo_contas_receber ncr
        INNER JOIN valores v 
            ON v.valor = ncr.valor 
           AND v.id = 23
        WHERE ncr.data_geracao > '2019-01-04'
          AND ncr.tipo = 'M'
          AND ncr.crm = medicos.crm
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

    -- Último lançamento da competência
    lanc.valor AS valor_lancamento

FROM medicos
INNER JOIN medicos_grupospgto 
    ON medicos.crm = medicos_grupospgto.crm
INNER JOIN tipoassoc 
    ON tipoassoc.codtipoassoc = medicos.codtipoassociado

LEFT JOIN (
    SELECT nl.crm, nl.valor
    FROM simers.novos_lancamentos nl
    INNER JOIN (
        SELECT crm, MAX(id) AS ultimo_id
        FROM simers.novos_lancamentos
        WHERE competencia = '052026'
        GROUP BY crm
    ) ult 
        ON ult.crm = nl.crm 
       AND ult.ultimo_id = nl.id
) AS lanc 
    ON lanc.crm = medicos.crm

WHERE 
    (tipoassoc.socio = 1 OR medicos.socio_amerers = 1)
    AND medicos.dataassociacao <= '2026-05-10'   -- esta data é alterado pela data de vencimento
    AND tipoassoc.percentual_mens > 0
    AND medicos_grupospgto.ref_grupo = 1
    AND medicos_grupospgto.ref_forma_pgto = 1

    AND (
        tipoassoc.socio = 1
        AND (
            (
                medicos.dataassociacao <= '2026-05-31' -- esta data é alterado pela data de vencimento
                AND (
                    medicos.datareassociacao = '0000-00-00'
                    OR medicos.datareassociacao = ''
                    OR medicos.datareassociacao IS NULL
                )
            )
            OR
            (
                medicos.datareassociacao <= '2026-05-31'  -- esta data é alterado pela data de vencimento
                AND medicos.datareassociacao IS NOT NULL
                AND medicos.datareassociacao <> '0000-00-00'
                AND medicos.datareassociacao <> ''
            )
        )
    )

    AND (
        (
            medicos.em_retencao = 1
            AND DATE_ADD(medicos.data_retencao, INTERVAL 6 MONTH) <= '2026-05-31'   -- esta data é alterado pela data de vencimento
        )
        OR medicos.em_retencao = 0
    );