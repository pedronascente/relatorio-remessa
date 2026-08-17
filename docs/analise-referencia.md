# Analise da pasta referencia

Analise realizada sem alterar os arquivos originais.

## Arquivos encontrados

| Arquivo | Tipo | Resumo |
| --- | --- | --- |
| `referencia/boleto.sql` | SQL | Consulta de associados para forma de pagamento boleto (`ref_forma_pgto = 2`). |
| `referencia/cartao.sql` | SQL | Consulta de associados para cartao (`ref_forma_pgto = 3`). |
| `referencia/debito.sql` | SQL | Consulta de associados para debito em conta (`ref_forma_pgto = 1`). |
| `referencia/delegacia.sql` | SQL | Consulta por delegacia (`ref_forma_pgto = 8`). |
| `referencia/pix.sql` | SQL | Consulta para PIX (`ref_forma_pgto = 18`) com subconsulta direta do ultimo lancamento. |
| `referencia/relatorios/boleto.csv` | CSV | 1.265 registros. |
| `referencia/relatorios/cartao.csv` | CSV | 1.860 registros. |
| `referencia/relatorios/debito.csv` | CSV | 10.980 registros. |
| `referencia/relatorios/delegacia.csv` | CSV | 76 registros. |
| `referencia/relatorios/pix.csv` | CSV | 24 registros. |
| `referencia/relatorios/pix.xlsx` | Excel | Exemplo de saida PIX, 24.008 bytes. |
| `referencia/relatorios/remessa_052026.xlsx` | Excel | Exemplo consolidado da competencia 05/2026, 1.576.440 bytes. |

## Consultas SQL identificadas

As cinco consultas leem `medicos`, `medicos_grupospgto`, `tipoassoc`, `novo_contas_receber`, `valores` e `simers.novos_lancamentos`. A competencia esta fixa como `052026` e deve virar parametro na Fase 2.

Parametros que precisam ser extraidos:

- Competencia no formato interno `MMAAAA`, atualmente `052026`.
- Data de validacao/vencimento, atualmente exemplos como `2026-05-10` e `2026-05-31`.
- Forma de pagamento por relatorio: debito `1`, boleto `2`, cartao `3`, delegacia `8`, PIX `18`.

## Colunas esperadas

Colunas comuns: `crm`, `nome`, `descricao`, `residente`, `desconto_formado`, `novo_desconto_formado`, `desconto_promocional`, `dataassociacao`, `datareassociacao`, `desconto_promocional_30`, `desconto_promocional_75`, `desconto_promocional_50`, `desconto_crm`, `quantidade_mensalidades_cobradas`, `dataformatura`, `socio`, `socio_amerers`, `assoc_residencia`, `datarevalida`, `data_desconto`, `data_isento`, `isento`, `isento_50`, `valor_lancamento`.

`cartao.csv` e `delegacia.csv` tambem trazem `tipoassoc`. A ordem de colunas varia entre os relatorios, entao a Fase 2 deve tratar schemas por tipo.

## Regras observadas

- Associado elegivel quando `socio = 1` ou `socio_amerers = 1`.
- `percentual_mens > 0`.
- Grupo de pagamento `ref_grupo = 1`.
- Data de associacao/reassociacao comparada contra data de corte.
- Retencao permite cobranca quando `data_retencao + 6 meses <= data de corte`.
- Descontos dependem de residencia, data de formatura, data de associacao e regras de 37/49 meses.
- `valor_lancamento` busca o ultimo lancamento da competencia.

## Duvidas e inconsistencias

- As datas fixas misturam `2026-05-10`, `2026-05-31`, `2025-08-06` e em `delegacia.sql` aparece `2026-05-06` no desconto formado.
- Algumas colunas usam `0000-00-00`, string vazia, `NULL` e `\N`; a normalizacao deve ser explicita.
- O arquivo consolidado `remessa_052026.xlsx` nao possui SQL proprio na referencia.
- CSVs parecem tabulados apesar da extensao `.csv`.

## Sugestao para Fase 2

Criar resolvers por tipo de relatorio, parametrizar competencia e datas, validar parametros via Form Request, executar consultas somente em conexao externa dedicada e gerar Excel por exportador especifico. Guardar historico em `financial_report_histories` e processar em fila.
