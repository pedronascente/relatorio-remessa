# Relatorio de prontidao para implementacao real

Analise realizada em cima do estado atual da Fase 2.

## Situacao atual

O sistema ja possui uma base funcional para solicitar, acompanhar e baixar relatorios:

- API de historico em `financial_report_histories`.
- Criacao de solicitacao por `POST /api/financial-reports`.
- Listagem, detalhe, retry, exclusao e exportacao.
- Job `GenerateFinancialReportJob`.
- Gerador local que copia CSVs de `referencia/relatorios` para `storage/app/reports`.
- Download de CSV pelo endpoint de exportacao.
- Testes de API e frontend passando.

Esse fluxo valida a arquitetura ponta a ponta, mas ainda nao representa a geracao financeira real.

## Principais lacunas para producao

### 1. Fonte de dados real

Hoje o `ExcelReportGenerator` nao executa SQL. Ele apenas copia arquivos locais de referencia. A conexao `reports_database` existe em `config/database.php`, mas ainda nao e usada por nenhum servico de consulta.

Falta:

- Validar credenciais reais no `.env`.
- Testar conectividade com o banco externo.
- Criar camada de executor SQL usando `DB::connection('reports_database')`.
- Garantir usuario somente leitura no banco financeiro.
- Definir timeout, limite de memoria e estrategia para consultas grandes.

### 2. SQLs parametrizadas

As SQLs em `referencia/*.sql` ainda possuem valores fixos:

- Competencia fixa `052026`.
- Datas fixas `2026-05-10`, `2026-05-31`, `2025-08-06`.
- Em `delegacia.sql`, ha uma regra diferente com `2026-05-06`.
- `pix.sql` contem `USE simers;`, que nao deve ser executado diretamente pela aplicacao.

Falta transformar essas SQLs em templates seguros ou query builders com parametros nomeados.

Parametros minimos:

- `competence` em `MMAAAA`.
- `validation_date`.
- Data final da competencia.
- Data base para descontos de formado.
- Forma de pagamento por tipo de relatorio.

### 3. Regras de negocio pendentes de confirmacao

Existem diferencas entre os relatorios que precisam de aprovacao funcional:

- Boleto/debito/pix usam `dataassociacao <= 2026-05-10` em alguns pontos.
- Cartao usa `dataassociacao <= 2026-05-31`.
- Delegacia usa `dataassociacao < 2026-05-06` para `desconto_formado`.
- A data `2025-08-06` parece regra fixa, mas precisa confirmar se e fixa mesmo ou derivada da competencia/data de validacao.
- O consolidado nao possui SQL propria e foi removido da geracao ate existir regra homologada.

Sem essa confirmacao, a implementacao real pode gerar numeros divergentes dos relatorios usados pelo financeiro.

### 4. Excel real

O download atual e CSV tabulado, nao `.xlsx`.

Falta:

- Instalar e configurar uma biblioteca Excel.
- Gerar abas, formatos, larguras, cabecalhos e encoding conforme padrao esperado.
- Validar se o formato final deve continuar tabulado `.csv` ou virar `.xlsx`.
- Criar testes comparando cabecalhos, ordem de colunas e totais.

### 5. Fila e processamento assincrono

O job implementa `ShouldQueue` e agora e despachado para fila. O ambiente usa fila `database` para evitar requisicoes HTTP presas em consultas pesadas.

Falta:

- Trocar para dispatch assincrono.
- Definir `QUEUE_CONNECTION`, preferencialmente Redis.
- Subir worker no Docker.
- Definir retry/backoff/timeout.
- Garantir que a tela acompanhe `PENDING`, `PROCESSING`, `COMPLETED` e `ERROR` com polling ou refresh.

### 6. Seguranca e acesso

As rotas de relatorio estao sem middleware de autenticacao. `requested_by` fica `null` quando nao ha usuario logado.

Falta:

- Definir autenticacao.
- Proteger rotas API.
- Registrar usuario solicitante.
- Restringir download a usuarios autorizados.
- Sanitizar mensagens de erro para nao expor SQL, host, schema ou credenciais.
- Definir auditoria minima.

### 7. Frontend ainda tem fallback simulado

`reportService.ts` captura qualquer erro da API e cai no mock. Isso mascara erros reais de validacao, banco, permissao ou servidor.

Falta:

- Remover fallback automatico em ambiente real.
- Usar fallback somente em modo demo explicito.
- Manter textos da interface alinhados ao modo atual e evitar mensagens de mock em ambiente real.
- Implementar polling de status para job assincrono.
- Usar filtros/paginacao do servidor em vez de filtrar apenas o lote carregado.

### 8. Ciclo de vida dos arquivos

Hoje a exclusao do historico nao remove arquivo gerado em `storage`.

Falta:

- Definir se excluir historico apaga arquivo.
- Criar rotina de limpeza de arquivos antigos.
- Evitar sobrescrita.
- Definir retencao e trilha de auditoria.

### 9. Testes faltantes

Existem testes basicos de API e frontend, mas ainda nao cobrem a regra financeira real.

Falta:

- Testar parametrizacao das cinco SQLs.
- Testar ordem de colunas por tipo.
- Testar contagem de registros.
- Testar exportacao real.
- Testar erros de banco.
- Testar permissao/autenticacao.
- Testar processamento em fila.

## Bugs e riscos logicos identificados

1. `consolidado` nao possui fonte real; ja foi removido da geracao e deve continuar bloqueado ate existir regra correspondente.
2. A fila agora esta ativa, mas os parametros de timeout, retentativas e volume ainda precisam ser homologados com consultas reais.
3. O gerador atual ignora `competence` e `validation_date` para buscar dados; usa esses campos apenas no nome/metadata.
4. `reportService.ts` pode esconder falhas reais da API ao cair automaticamente no mock.
5. A tela ainda comunica simulacao, mesmo com API e download local ja ativos.
6. Filtros e paginacao estao sendo tratados no frontend sobre o conjunto carregado, enquanto a API ja tem filtros/paginacao.
7. Excluir historico nao remove arquivo gerado.
8. Mensagens de erro do job gravam `getMessage()` diretamente no historico.
9. SQLs contem datas literais e diferencas de regra que precisam ser normalizadas ou aprovadas.
10. Rotas de relatorio estao sem autenticacao/autorizacao.

## Plano de acao proposto

### Etapa 1 - Congelar contrato de saida

Status: implementada.

Objetivo: garantir que todo relatorio real saia com as mesmas colunas dos CSVs aprovados.

Entregas:

- Cabecalhos oficiais por tipo foram mapeados em `ReportOutputContract`.
- Testes de contrato foram criados para `boleto`, `cartao`, `debito`, `delegacia` e `pix`.
- A saida atual permanece CSV tabulado, igual aos modelos aprovados.
- `consolidado` foi removido da lista de geracao e passou a ser rejeitado pela API ate existir regra real.

Criterio de aceite:

- Testes provam ordem de colunas e contagem basica por tipo.

### Etapa 2 - Parametrizar uma SQL piloto

Status: implementada e homologada tecnicamente para PIX real.

Objetivo: implementar uma consulta real com baixo volume antes das demais.

Relatorio recomendado: `pix`.

Entregas:

- `USE simers;` nao e usado no executor da aplicacao.
- Competencia e datas foram convertidas em parametros nomeados.
- O executor `PixReportQuery` usa `DB::connection('reports_database')`.
- O gerador preserva o mesmo layout tabulado do CSV aprovado.
- A ativacao do banco real depende de `REPORTS_PIX_SOURCE=database`; o padrao local continua `reference`.
- A SQL foi otimizada para iniciar por `medicos_grupospgto` usando o indice composto de grupo/forma de pagamento.
- Probe limitado: 25 linhas em 2,61 segundos.
- Geracao completa validada: 38 registros, arquivo CSV gerado e download HTTP 200.

Criterio de aceite:

- Com `REPORTS_PIX_SOURCE=database`, PIX executa a consulta real e gera arquivo com cabecalho igual ao modelo. O total tecnico validado para `07/2026` com data `2026-07-31` foi de 38 registros; ainda depende de aprovacao funcional do financeiro.

### Etapa 3 - Conectar banco externo com seguranca

Status: implementada e validada tecnicamente.

Objetivo: deixar o acesso ao banco financeiro controlado e observavel.

Entregas:

- `.env.example` documenta `REPORTS_DB_*`, `REPORTS_DB_TIMEOUT`, `REPORTS_DB_QUERY_TIMEOUT_MS` e `REPORTS_PIX_SOURCE`.
- Foi criado o comando `php artisan reports:check-connection`.
- O comando testa conexao e tabelas esperadas sem alterar dados financeiros.
- Erros de conexao sao sanitizados para nao expor host, schema, SQL ou credenciais.
- A conexao `reports_database` possui timeout configuravel.

Criterio de aceite:

- Com as credenciais reais configuradas no `.env`, o comando conectou, identificou as tabelas esperadas no schema `simers` e nao gravou nada no banco externo.

### Etapa 4 - Processamento assincrono

Status: implementada com fila `database`.

Objetivo: evitar que requisicoes HTTP fiquem presas em relatorios pesados.

Entregas:

- `dispatchSync` foi substituido por dispatch em fila.
- Foi criada a migration da tabela `jobs`.
- `QUEUE_CONNECTION=database` passou a ser o padrao documentado.
- O Docker Compose ganhou o servico `queue`.
- O frontend ganhou polling enquanto houver relatorios `PENDING` ou `PROCESSING`.
- O worker roda com `--tries=2` e `--timeout=120`.

Criterio de aceite:

- Validado em smoke test: o `POST` retornou `PENDING`, o worker processou para `COMPLETED` e o download retornou `200`.

### Etapa 5 - Implementar demais relatorios reais

Status: `delegacia` e `boleto` implementados e homologados tecnicamente; cartao e debito pendentes.

Objetivo: migrar boleto, cartao, debito e delegacia para SQL parametrizada.

Ordem sugerida:

1. `pix`
2. `delegacia`
3. `boleto`
4. `cartao`
5. `debito`

Resultado tecnico de `delegacia`:

- Fonte real ativavel por `REPORTS_DELEGACIA_SOURCE=database`.
- Regra divergente de desconto formado mantida em `REPORTS_DELEGACIA_FORMED_DISCOUNT_LIMIT_DATE=2026-05-06`.
- Probe limitado: 25 linhas em 1,02 segundos.
- Geracao completa validada para `07/2026` / `2026-07-31`: 76 registros, arquivo CSV gerado e download HTTP 200.

Resultado tecnico de `boleto`:

- Fonte real ativavel por `REPORTS_BOLETO_SOURCE=database`.
- SQL otimizada para obter CRMs distintos da forma de pagamento antes das regras financeiras.
- Probe inicial: 25 linhas em 88,89 segundos.
- Probe apos otimizacao: 25 linhas em 1,74 segundos.
- Geracao completa validada para `07/2026` / `2026-07-31`: 1.265 registros, arquivo CSV gerado e download HTTP 200.

Criterio de aceite:

- Cada relatorio tem teste de cabecalho, execucao e total validado com amostra.

### Etapa 6 - Exportacao Excel final

Objetivo: entregar o formato definitivo para o financeiro.

Entregas:

- Instalar biblioteca Excel.
- Gerar `.xlsx` quando aprovado.
- Manter CSV tabulado como alternativa, se necessario.
- Ajustar content-type, nome de arquivo e tamanho.

Criterio de aceite:

- Arquivo abre corretamente no Excel e preserva colunas, acentos, numeros e datas.

### Etapa 7 - Autenticacao, auditoria e operacao

Objetivo: preparar uso real por equipe.

Entregas:

- Proteger rotas.
- Preencher `requested_by`.
- Auditar geracao/download/exclusao/retry.
- Definir retencao de arquivos.
- Sanitizar erros.

Criterio de aceite:

- Usuario nao autenticado nao acessa API; usuario autenticado deixa trilha de auditoria.

## Decisoes que precisam de aprovacao

1. A saida final deve ser CSV tabulado como os exemplos ou `.xlsx` real?
2. O relatorio `consolidado` deve continuar fora da tela ou precisa de regra propria?
3. Podemos comecar pela SQL real do `pix`?
4. A data `2025-08-06` e fixa ou deve ser calculada?
5. Para `delegacia`, a data `2026-05-06` e regra correta ou erro da SQL original?
6. As rotas ja devem exigir login nesta etapa ou so depois da consulta real?
7. A exclusao do historico deve apagar o arquivo gerado?

## Recomendacao

Nao avancar direto para todos os relatorios. O caminho mais seguro agora e validar PIX com dados reais e so depois replicar o padrao para os demais tipos.
