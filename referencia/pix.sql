USE simers;


SELECT DISTINCT
    medicos.crm,
    medicos.nome,
    tipoassoc.descricao,

    -- Flags e regras de descontos
    IF(
        medicos.residente = 1
        AND medicos.datafimresidente >= '2026-05-31',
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

    -- Campos de descontos e datas
    medicos.desconto_25_porcento AS desconto_promocional,
    medicos.desconto_promocional_30,
    medicos.desconto_promocional_50,
    medicos.desconto_promocional_75,
    medicos.desconto_crm,
    medicos.dataassociacao,
    medicos.datareassociacao,
    medicos.dataformatura,
    medicos.datarevalida,
    medicos.data_desconto,
    medicos.data_isento,
    medicos.isento,
    medicos.isento_50,
    medicos.assoc_residencia,
    medicos.socio_amerers,
    tipoassoc.socio AS socio,

    -- Quantidade de mensalidades cobradas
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

    -- Valor do último lançamento da competência (FORMA SEGURA)
    (
        SELECT nl.valor
        FROM simers.novos_lancamentos nl
        WHERE nl.crm = medicos.crm
          AND nl.competencia = '052026'
        ORDER BY nl.id DESC
        LIMIT 1
    ) AS valor_lancamento

FROM medicos
INNER JOIN medicos_grupospgto
    ON medicos.crm = medicos_grupospgto.crm
INNER JOIN tipoassoc
    ON tipoassoc.codtipoassoc = medicos.codtipoassociado

WHERE
    (tipoassoc.socio = 1 OR medicos.socio_amerers = 1)
    AND medicos.dataassociacao <= '2026-05-10'
    AND tipoassoc.percentual_mens > 0
    AND medicos_grupospgto.ref_grupo = 1
    AND medicos_grupospgto.ref_forma_pgto = 18

    AND (
        tipoassoc.socio = 1
        AND (
            (
                medicos.dataassociacao <= '2026-05-31'
                AND (
                    medicos.datareassociacao IS NULL
                    OR medicos.datareassociacao = ''
                    OR medicos.datareassociacao = '0000-00-00'
                )
            )
            OR
            (
                medicos.datareassociacao <= '2026-05-31'
                AND medicos.datareassociacao IS NOT NULL
                AND medicos.datareassociacao <> '0000-00-00'
                AND medicos.datareassociacao <> ''
            )
        )
    )

    AND (
        (
            medicos.em_retencao = 1
            AND DATE_ADD(medicos.data_retencao, INTERVAL 6 MONTH) <= '2026-05-31'
        )
        OR medicos.em_retencao = 0
    );