# Fase 2 - Backend iniciado

Estrutura sugerida:

```text
app/
  Contracts/Reports/FinancialReportGeneratorInterface.php
  Contracts/Reports/FinancialReportRepositoryInterface.php
  DTOs/Reports/GenerateFinancialReportDTO.php
  Enums/ReportStatus.php
  Http/Controllers/FinancialReportController.php
  Http/Requests/GenerateFinancialReportRequest.php
  Http/Resources/FinancialReportResource.php
  Jobs/GenerateFinancialReportJob.php
  Models/FinancialReportHistory.php
  Repositories/FinancialReportRepository.php
  Services/Reports/FinancialReportService.php
  Services/Reports/ReportQueryResolver.php
  Services/Reports/ExcelReportGenerator.php
  Exports/FinancialReportExport.php
```

## Fluxo alvo

1. Validar `report_type`, `competence` e `validation_date`.
2. Criar historico com status `PENDING`.
3. Enfileirar `GenerateFinancialReportJob`.
4. Resolver SQL parametrizado por tipo de relatorio.
5. Consultar a conexao `reports_database`.
6. Gerar Excel com `maatwebsite/excel`.
7. Salvar arquivo em `storage`.
8. Atualizar historico para `COMPLETED` ou `ERROR`.
9. Registrar logs, auditoria e eventos.

## Status atual

Ja existe estrutura inicial para controller, request, resource, DTO, enum, model, repository, services, job, export placeholder e migration de historico.

Nesta primeira entrega da Fase 2, a API passou a persistir e consultar historico local:

- `GET /api/financial-reports`: lista historico com filtros basicos.
- `POST /api/financial-reports`: valida entrada e cria registro `PENDING`.
- `GET /api/financial-reports/{financialReport}`: detalha um registro.
- `PATCH /api/financial-reports/{financialReport}/retry`: recoloca registros com erro em `PENDING`.
- `DELETE /api/financial-reports/{financialReport}`: remove registro do historico.

## Geracao local inicial

Foi conectado um gerador inicial controlado para os CSVs de amostra da pasta `referencia/relatorios`. Ao solicitar um relatorio com arquivo de referencia disponivel, o job roda em modo sincronizado, copia o CSV para `storage/app/reports`, conta os registros de dados, atualiza o historico para `COMPLETED` e libera download pelo endpoint de exportacao.

O contrato de saida dos cinco CSVs aprovados esta mapeado em `ReportOutputContract`. O relatorio `consolidado` foi removido da geracao porque nao ha SQL ou CSV homologado para ele.

O PIX possui consulta real parametrizada em `PixReportQuery`. Para ativar a consulta no banco externo, configurar `REPORTS_PIX_SOURCE=database` e preencher as variaveis `REPORTS_DB_*` no `.env`.

Foi criado o comando `php artisan reports:check-connection` para validar a conexao externa sem escrita no banco financeiro. Com as credenciais reais, ele confirmou conexao e tabelas esperadas no schema `simers`.

Tambem foi criado `php artisan reports:probe-pix` para medir a consulta real do PIX com limite de linhas. Apos otimizacao, o probe de 25 linhas rodou em 2,61 segundos e a geracao completa de PIX para `07/2026` / `2026-07-31` concluiu com 38 registros e download HTTP 200.

O relatorio `delegacia` tambem possui consulta real parametrizada em `DelegaciaReportQuery`, ativada por `REPORTS_DELEGACIA_SOURCE=database`. A data divergente do SQL original foi mantida como configuracao explicita em `REPORTS_DELEGACIA_FORMED_DISCOUNT_LIMIT_DATE`. O probe de 25 linhas rodou em 1,02 segundos e a geracao completa para `07/2026` / `2026-07-31` concluiu com 76 registros e download HTTP 200.

O relatorio `boleto` possui consulta real parametrizada em `BoletoReportQuery`, ativada por `REPORTS_BOLETO_SOURCE=database`. A SQL foi ajustada para reduzir primeiro os CRMs da forma de pagamento boleto. O probe caiu de 88,89 segundos para 1,74 segundos em 25 linhas, e a geracao completa para `07/2026` / `2026-07-31` concluiu com 1.265 registros e download HTTP 200.

O processamento assincrono esta habilitado com fila `database`. A migration `jobs` foi adicionada, o Docker Compose possui servico `queue`, e a tela faz polling enquanto houver relatorios `PENDING` ou `PROCESSING`.

Esse fluxo valida a arquitetura ponta a ponta, mas ainda nao gera `.xlsx` com `maatwebsite/excel` e ainda depende da homologacao dos totais contra o banco externo.
