# Relatorios Financeiros de Remessas

Aplicacao Laravel 10 + Vue 3 para geracao e acompanhamento de relatorios financeiros de remessas. O sistema mantem historico local, processa relatorios em fila, consulta a base financeira externa e exporta CSV tabulado no contrato aprovado em `referencia/relatorios`.

## Arquitetura

- **Frontend:** Vue 3, TypeScript, Vite, Axios.
- **Backend:** Laravel 10, PHP 8.4, PHP-FPM.
- **Servidor web:** Nginx.
- **Banco local:** MySQL para historico, fila e metadados da aplicacao.
- **Banco externo:** conexao `reports_database`, usada apenas para consultar os dados financeiros.
- **Fila:** Laravel Queue com driver `database`.
- **Worker:** container `queue`, responsavel por executar `GenerateFinancialReportJob`.
- **Cache/sessao:** Redis.
- **Deploy local:** Docker Compose.

Fluxo resumido:

1. Usuario solicita um relatorio pela tela.
2. API cria registro em `financial_report_histories` com status `PENDING`.
3. Job entra na fila `jobs`.
4. Worker muda o status para `PROCESSING`.
5. Consulta real roda na base externa.
6. CSV e salvo em `storage/app/reports`.
7. Historico muda para `COMPLETED` ou `ERROR`.
8. Tela atualiza automaticamente enquanto houver `PENDING` ou `PROCESSING`.

## Estrutura Principal

- `app/Http/Controllers/FinancialReportController.php`: endpoints da API.
- `app/Http/Requests/GenerateFinancialReportRequest.php`: validacao da solicitacao.
- `app/Http/Resources/FinancialReportResource.php`: formato JSON de saida.
- `app/Services/Reports`: gerador, contrato de colunas e consultas SQL por tipo.
- `app/Jobs/GenerateFinancialReportJob.php`: processamento assincrono.
- `app/Repositories/FinancialReportRepository.php`: acesso ao historico.
- `resources/js/components/reports`: componentes da interface.
- `resources/js/composables`: estado/filtros/toasts.
- `database/migrations`: tabelas locais e indices.
- `referencia`: SQLs e CSVs usados como referencia/contrato.

## Variaveis Importantes

### Aplicacao

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost
LOG_LEVEL=warning
```

Para desenvolvimento local, pode usar:

```env
APP_ENV=local
APP_DEBUG=true
LOG_LEVEL=debug
```

### Banco Local

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=
MYSQL_ALLOW_EMPTY_PASSWORD=yes
```

### Redis, Cache e Sessao

```env
CACHE_DRIVER=redis
SESSION_DRIVER=redis
REDIS_HOST=redis
REDIS_PORT=6379
REDIS_CLIENT=phpredis
```

### Fila

```env
QUEUE_CONNECTION=database
```

O worker precisa estar ativo. Sem ele, relatorios ficam em `PENDING` ou `PROCESSING`.

### Banco Externo dos Relatorios

```env
REPORTS_DB_CONNECTION=mysql
REPORTS_DB_HOST=127.0.0.1
REPORTS_DB_PORT=3306
REPORTS_DB_DATABASE=db_saas
REPORTS_DB_USERNAME=reports_user
REPORTS_DB_PASSWORD=
REPORTS_DB_CHARSET=utf8mb4
REPORTS_DB_COLLATION=utf8mb4_unicode_ci
REPORTS_DB_TIMEOUT=10
REPORTS_DB_QUERY_TIMEOUT_MS=60000
```

Use usuario somente leitura em producao.

### Fonte dos Relatorios

Cada relatorio pode usar CSV local de referencia ou consulta real no banco externo:

```env
REPORTS_PIX_SOURCE=reference
REPORTS_DELEGACIA_SOURCE=reference
REPORTS_BOLETO_SOURCE=reference
REPORTS_CARTAO_SOURCE=reference
REPORTS_DEBITO_SOURCE=reference
```

Para consulta real:

```env
REPORTS_PIX_SOURCE=database
REPORTS_DELEGACIA_SOURCE=database
REPORTS_BOLETO_SOURCE=database
REPORTS_CARTAO_SOURCE=database
REPORTS_DEBITO_SOURCE=database
```

## Procedimento Para Ambiente DEV

Use DEV quando estiver implementando, depurando tela/API ou trabalhando sem acesso seguro a base externa.

### 1. Preparar `.env`

No Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

No Linux/WSL:

```bash
cp .env.example .env
```

Para DEV, ajuste:

```env
APP_ENV=local
APP_DEBUG=true
LOG_LEVEL=debug
REPORTS_PIX_SOURCE=reference
REPORTS_DELEGACIA_SOURCE=reference
REPORTS_BOLETO_SOURCE=reference
REPORTS_CARTAO_SOURCE=reference
REPORTS_DEBITO_SOURCE=reference
```

### 2. Subir containers

```bash
docker compose build
docker compose up -d mysql redis app nginx queue node
```

### 3. Instalar dependencias e configurar Laravel

```bash
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app php artisan optimize:clear
```

### 4. Compilar frontend

```bash
docker compose exec node npm install
docker compose exec node npm run build
```

Acesse:

```text
http://localhost:8080/relatorios-remessas
```

### 5. Vite em modo desenvolvimento

Para hot reload:

```bash
docker compose --profile dev up -d node-dev
```

Vite fica em:

```text
http://localhost:5173
```

Se voltar para assets compilados e a pagina ficar branca, remova `public/hot` e rode `npm run build`.

### 6. Testes em DEV

```bash
php artisan test
npm run test -- --run
npm run build
```

Tambem pode rodar PHP dentro do container:

```bash
docker compose exec app php artisan test
```

## Procedimento Para Ambiente de Producao

Use producao/homologacao quando for consultar a base real e entregar relatorios para validacao operacional.

### 1. Configurar `.env` de producao

```env
APP_ENV=production
APP_DEBUG=false
LOG_LEVEL=warning
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=database
```

Configure a base externa:

```env
REPORTS_DB_HOST=<host-da-base>
REPORTS_DB_PORT=3306
REPORTS_DB_DATABASE=<database>
REPORTS_DB_USERNAME=<usuario-somente-leitura>
REPORTS_DB_PASSWORD=<senha>
REPORTS_DB_CHARSET=utf8
REPORTS_DB_COLLATION=utf8_unicode_ci
```

Ative as consultas reais:

```env
REPORTS_PIX_SOURCE=database
REPORTS_DELEGACIA_SOURCE=database
REPORTS_BOLETO_SOURCE=database
REPORTS_CARTAO_SOURCE=database
REPORTS_DEBITO_SOURCE=database
```

### 2. Build e subida dos containers

```bash
docker compose build app queue
docker compose up -d mysql redis app nginx queue
```

Para producao final, prefira imagem Docker com codigo copiado no build, sem bind mount `.:/var/www/html`. O bind mount e util em DEV, mas e mais lento em Docker Desktop/Windows.

### 3. Instalar dependencias sem dev

```bash
docker compose exec app composer install --no-dev --optimize-autoloader
```

### 4. Migrations

```bash
docker compose exec app php artisan migrate --force
```

### 5. Otimizacoes Laravel

```bash
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
```

### 6. Frontend de producao

```bash
docker compose exec node npm install
docker compose exec node npm run build
```

Em servidor produtivo, o ideal e gerar os assets no pipeline de build e publicar `public/build`.

### 7. Validar servicos

```bash
docker compose ps
docker compose logs --tail=100 app
docker compose logs --tail=100 queue
docker compose logs --tail=100 nginx
```

O container `queue` precisa ficar `Up`. Se ele parar, relatorios ficam pendentes.

### 8. Validar banco externo

```bash
docker compose exec app php artisan reports:check-connection
docker compose exec app php artisan reports:inspect-indexes
```

### 9. Validar consultas reais com limite

```bash
docker compose exec app php artisan reports:probe-pix --limit=25
docker compose exec app php artisan reports:probe-delegacia --limit=25
docker compose exec app php artisan reports:probe-boleto --limit=25
docker compose exec app php artisan reports:probe-cartao --limit=25
docker compose exec app php artisan reports:probe-debito --limit=25
```

### 10. Validar tela

Acesse:

```text
http://localhost:8080/relatorios-remessas
```

Gere um relatorio pequeno primeiro, por exemplo PIX ou Delegacia.

## Operacao Diaria

### Ver status dos containers

```bash
docker compose ps
```

### Ver fila

```bash
docker compose logs -f queue
docker compose exec app php artisan queue:failed
```

### Status na tela

- `Pendente`: entrou na fila, mas o worker ainda nao pegou.
- `Processando`: worker pegou e a consulta/geracao esta em andamento.
- `Concluido`: CSV gerado e disponivel para download.
- `Erro`: falha na geracao. Abra detalhes para ver a mensagem.

Se ficar preso em `Pendente`, confira se o container `queue` esta rodando.

Se ficar preso em `Processando`, confira logs do `queue` e a duracao da consulta no banco externo.

### Limpar caches apos mudancas

Em DEV:

```bash
docker compose exec app php artisan optimize:clear
```

Em producao, apos mudancas:

```bash
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
docker compose restart app queue
```

Como o OPcache de producao usa `opcache.validate_timestamps=0`, mudancas PHP exigem restart/rebuild do container.

## Comandos Uteis

```bash
docker compose ps
docker compose logs -f
docker compose logs -f queue
docker compose exec app php artisan migrate:status
docker compose exec app php artisan reports:check-connection
docker compose exec app php artisan queue:failed
docker compose exec app php artisan optimize:clear
docker compose down
```

## Solucao de Problemas

### Pagina branca

```bash
npm run build
```

Confira se existe:

```text
public/build/manifest.json
```

### Relatorio nao sai de `Pendente`

```bash
docker compose ps
docker compose logs -f queue
docker compose up -d queue
```

### Relatorio nao sai de `Processando`

```bash
docker compose logs --tail=200 queue
docker compose exec app php artisan queue:failed
```

Depois valide a consulta com probe:

```bash
docker compose exec app php artisan reports:probe-boleto --limit=25
```

### API lenta

Verifique se ambiente esta otimizado:

```bash
docker compose exec app php artisan about --only=environment
docker compose exec app php -i | grep opcache.validate_timestamps
```

Em producao esperado:

- `Environment`: `production`
- `Debug Mode`: `OFF`
- `opcache.validate_timestamps`: `Off`

### Erro ao excluir item

O DELETE correto deve retornar `204`. Verifique:

```bash
curl -i -X DELETE http://localhost:8080/api/financial-reports/<id> -H "Accept: application/json"
```

### Permissoes Linux sem `777`

```bash
sudo chown -R $USER:www-data storage bootstrap/cache
chmod -R ug+rw storage bootstrap/cache
```

## Evidencias de Validacao

Antes de entregar uma versao:

```bash
php artisan test
npm run test -- --run
npm run build
docker compose exec app php artisan reports:check-connection
docker compose exec app php artisan queue:failed
```

Resultado esperado:

- Testes PHP passando.
- Testes frontend passando.
- Build Vite gerado.
- Conexao externa OK quando `REPORTS_*_SOURCE=database`.
- Nenhum job falho.

## Pendencias Para Producao Controlada

- Usar usuario somente leitura na base externa.
- Definir politica de retencao/limpeza de `storage/app/reports`.
- Definir se CSV tabulado atende ou se sera necessario `.xlsx` real.
- Adicionar auditoria operacional mais detalhada, se exigido pela area financeira.
