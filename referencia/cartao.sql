SELECT DISTINCT
    m.crm,
    m.nome,
    m.codtipoassociado AS tipoassoc,
    ta.descricao AS descricao,
    
    -- Indicadores e regras de desconto
    IF(
        m.residente = 1 
        AND m.datafimresidente >= '2026-05-31',  -- esta data é alterado pela data de vencimento
        1, 0
    ) AS residente,

    IF(
        m.dataassociacao < '2025-08-06'
        AND m.dataformatura >= DATE_SUB('2026-05-10', INTERVAL 49 MONTH),
        1, 0
    ) AS desconto_formado,

    IF(
        m.dataformatura >= DATE_SUB('2026-05-10', INTERVAL 37 MONTH),
        1, 0
    ) AS novo_desconto_formado,

    m.desconto_25_porcento AS desconto_promocional,
    m.dataassociacao,
    m.datareassociacao,
    m.desconto_promocional_30,
    m.desconto_promocional_75,
    m.desconto_promocional_50,
    m.desconto_crm,

    -- Quantidade de mensalidades cobradas
    (
        SELECT COUNT(*)
        FROM novo_contas_receber ncr
        INNER JOIN valores v 
            ON v.valor = ncr.valor 
           AND v.id = 23
        WHERE ncr.data_geracao > '2019-01-04'
          AND ncr.tipo = 'M'
          AND ncr.crm = m.crm
    ) AS quantidade_mensalidades_cobradas,

    m.dataformatura,
    ta.socio AS socio,
    m.socio_amerers,
    m.assoc_residencia,
    m.datarevalida,
    m.data_desconto,
    m.data_isento,
    m.isento,
    m.isento_50,

    -- Último lançamento da competência
    lanc.valor AS valor_lancamento

FROM medicos m
INNER JOIN medicos_grupospgto mg 
    ON mg.crm = m.crm
INNER JOIN tipoassoc ta 
    ON ta.codtipoassoc = m.codtipoassociado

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
    ON lanc.crm = m.crm

WHERE
    (ta.socio = 1 OR m.socio_amerers = 1)
    AND m.dataassociacao <= '2026-05-31'  -- esta data é alterado pela data de vencimento
    AND ta.percentual_mens > 0
    AND mg.ref_grupo = 1
    AND mg.ref_forma_pgto = 3

    AND (
        ta.socio = 1
        AND (
            (
                m.dataassociacao <= '2026-05-31'  -- esta data é alterado pela data de vencimento
                AND (
                    m.datareassociacao = '0000-00-00'
                    OR m.datareassociacao = ''
                    OR m.datareassociacao IS NULL
                )
            )
            OR
            (
                m.datareassociacao <= '2026-05-31'  -- esta data é alterado pela data de vencimento
                AND m.datareassociacao IS NOT NULL
                AND m.datareassociacao <> '0000-00-00'
                AND m.datareassociacao <> ''
            )
        )
    )

    AND (
        (
            m.em_retencao = 1
            AND DATE_ADD(m.data_retencao, INTERVAL 6 MONTH) <= '2026-05-31'  -- esta data é alterado pela data de vencimento
        )
        OR m.em_retencao = 0
    )

ORDER BY m.crm;
