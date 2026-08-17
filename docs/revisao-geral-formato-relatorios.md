# Revisao geral - formato dos relatorios

Data da revisao: 31/07/2026

## Resultado executivo

Os CSVs gerados pelo sistema estao saindo com o mesmo cabecalho e a mesma ordem de colunas dos arquivos aprovados em `referencia/relatorios`.

PIX, Delegacia, Boleto, Cartao e Debito usam consulta real no banco de relatorios quando as variaveis `REPORTS_*_SOURCE` estao configuradas como `database`.

## Conferencia dos arquivos gerados

| Tipo | Fonte atual | Arquivo validado | Linhas de dados | Colunas | Cabecalho igual ao CSV de referencia |
| --- | --- | --- | ---: | ---: | --- |
| boleto | banco real | `boleto_072026_4ce9113c.csv` | 1265 | 24 | Sim |
| cartao | banco real | `cartao_072026_9ba3a23b.csv` | 1860 | 25 | Sim |
| debito | banco real | `debito_072026_e15d28f4.csv` | 10980 | 24 | Sim |
| delegacia | banco real | `delegacia_072026_84c47ee4.csv` | 76 | 25 | Sim |
| pix | banco real | `pix_072026_847722cd.csv` | 38 | 24 | Sim |

## Comparacao com as SQLs da pasta referencia

- PIX: `app/Services/Reports/PixReportQuery.php`, `ref_forma_pgto = 18`, 24 colunas na mesma ordem.
- Delegacia: `app/Services/Reports/DelegaciaReportQuery.php`, `ref_forma_pgto = 8`, 25 colunas na mesma ordem, regra `2026-05-06` mantida em configuracao.
- Boleto: `app/Services/Reports/BoletoReportQuery.php`, `ref_forma_pgto = 2`, 24 colunas na mesma ordem.
- Cartao: `app/Services/Reports/CartaoReportQuery.php`, `ref_forma_pgto = 3`, 25 colunas na mesma ordem, filtro de `dataassociacao` pelo fim da competencia conforme a referencia.
- Debito: `app/Services/Reports/DebitoReportQuery.php`, `ref_forma_pgto = 1`, 24 colunas na mesma ordem.

As SQLs implementadas nao sao copias textuais: foram parametrizadas e receberam ajustes de performance, mas mantem o contrato de saida e os filtros essenciais das consultas de referencia.

## Correcoes de producao aplicadas

1. O front-end nao cai mais para historico mockado se a API falhar.
2. A tela passou a exibir erro quando o historico nao carrega.
3. A interface nao mostra mais "Fase 2: processamento local"; agora indica consultas reais ativas.
4. O arquivo `resources/js/mocks/reports.ts` foi removido.
5. `REPORTS_CARTAO_SOURCE` e `REPORTS_DEBITO_SOURCE` foram adicionados.

## Riscos restantes

1. O sistema exporta CSV tabulado, nao XLSX.
2. Para producao, recomenda-se usuario de banco somente leitura restrito as tabelas consultadas.
3. Ainda falta politica operacional de retencao/limpeza dos arquivos em `storage/app/reports`.
4. A homologacao financeira deve comparar os totais finais com as consultas aprovadas pela area de negocio.

## Validacoes executadas

- `docker compose ps`: containers principais ativos.
- `php artisan reports:check-connection`: conexao com base de relatorios OK e tabelas esperadas OK.
- `php artisan reports:probe-cartao --limit=5`: OK, 5 linhas.
- `php artisan reports:probe-debito --limit=5`: OK, 5 linhas.
- `php artisan queue:failed`: nenhum job falho.
- `php artisan test`: 12 testes passaram, 35 assertions.
- `npm run test -- --run`: 12 testes passaram.
- `npm run build`: build de producao OK.
- Geracao API real de Cartao: ID 23, `COMPLETED`, 1.860 registros, cabecalho exportado igual a referencia.
- Geracao API real de Debito: ID 24, `COMPLETED`, 10.980 registros, cabecalho exportado igual a referencia.

## Plano de acao recomendado

1. Criar usuario de banco somente leitura para producao.
2. Fazer homologacao financeira comparando totais/linhas dos CSVs gerados contra o resultado direto das SQLs de referencia.
3. Definir retencao/limpeza dos arquivos em `storage/app/reports`.
4. Decidir se a entrega final deve continuar em `.csv` tabulado ou migrar/exportar tambem `.xlsx`.
5. Adicionar auditoria/logs operacionais mais detalhados para producao.
