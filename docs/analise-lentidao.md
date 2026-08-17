# Analise de lentidao da aplicacao

Data: 03/08/2026

## Sintoma medido

Antes das correcoes:

| Alvo | Tempo medido |
| --- | ---: |
| `GET /build/manifest.json` | 0,17s |
| `GET /relatorios-remessas` | 12,40s |
| `GET /api/financial-reports` | 13,26s |
| `php artisan about --only=environment` | 21s a 29s |

Conclusao: Nginx e arquivos estaticos respondem rapido. A lentidao esta no caminho PHP/Laravel/ambiente Docker, nao no front-end compilado.

Depois das correcoes e aquecimento do OPcache:

| Alvo | Tempo medido |
| --- | ---: |
| `GET /relatorios-remessas` | 0,31s a 0,68s |
| `GET /api/financial-reports` | 0,33s a 0,64s |

Observacao: o primeiro request apos rebuild/cache/restart ainda pode ser lento por aquecimento do PHP/OPcache. Os requests seguintes ficaram estaveis abaixo de 1s.

## Causas identificadas

### 1. Laravel rodando em modo local/debug

`.env` atual:

- `APP_ENV=local`
- `APP_DEBUG=true`
- `CACHE_DRIVER=file`
- `SESSION_DRIVER=file`
- `QUEUE_CONNECTION=database`

Impacto: o Laravel trabalha em modo de desenvolvimento, com mais verificacoes e escrita/leitura em arquivo. Em Docker Desktop no Windows, isso pesa bastante quando o projeto esta montado como volume.

### 2. Volume bind do Windows para dentro do container

O `docker-compose.yml` monta o projeto inteiro com:

```yaml
volumes:
  - .:/var/www/html
```

Impacto: Laravel/Composer leem muitos arquivos por request (`vendor`, `config`, `routes`, `app`, `storage`). Em Docker Desktop no Windows, esse I/O costuma ser muito mais lento que dentro do filesystem Linux do container/WSL.

Evidencia: arquivo estatico foi rapido, mas qualquer request que passa por `index.php` ficou lento.

### 3. PHP-FPM atingindo limite de processos

Log do container `app`:

```text
WARNING: [pool www] server reached pm.max_children setting (5), consider raising it
```

Impacto: quando a tela faz chamadas API/polling ou ha requests simultaneos, apenas 5 processos PHP atendem. Os demais ficam esperando, causando travamento perceptivel.

### 4. OPcache esta em modo de desenvolvimento

Configuracao atual:

- `opcache.enable=On`
- `opcache.validate_timestamps=On`
- `opcache.revalidate_freq=2`
- `opcache.enable_cli=Off`

Impacto: o PHP valida timestamps dos arquivos com frequencia. Em volume Windows, cada validacao aumenta custo de I/O.

### 5. Historico ainda sem indice composto para filtros reais

Tabela atual:

- `financial_report_histories`: 14 registros.
- `jobs`: 0 registros.
- `failed_jobs`: 0 registros.

Com poucos registros, isso nao explica a lentidao atual. Mas o `EXPLAIN` da listagem simples indicou `Using filesort`, entao em producao a listagem pode degradar quando o historico crescer.

## O que nao parece ser a causa principal

- Nginx: arquivo estatico respondeu em 0,17s.
- Volume do historico: apenas 14 registros.
- Jobs travados: tabela `jobs` vazia e `failed_jobs` vazia.
- CPU/memoria: `docker stats` nao mostrou saturacao continua.
- Consultas externas de relatorio: elas afetam geracao de arquivos, mas nao deveriam travar a tela inicial quando nenhum relatorio esta sendo processado.

## Plano de correcao recomendado

### Etapa 1 - Otimizacao de ambiente Laravel

Status: aplicada.

1. Configurar ambiente de producao/homologacao:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `LOG_LEVEL=warning`
2. Trocar drivers de arquivo por Redis quando possivel:
   - `CACHE_DRIVER=redis`
   - `SESSION_DRIVER=redis`
3. Rodar:
   - `php artisan optimize:clear`
   - `php artisan config:cache`
   - `php artisan route:cache`
   - `php artisan view:cache`

### Etapa 2 - Ajustar PHP-FPM e OPcache

Status: aplicada.

1. Subir `pm.max_children` acima de 5.
2. Criar config PHP de producao:
   - `opcache.validate_timestamps=0`
   - `opcache.memory_consumption=256`
   - `opcache.max_accelerated_files=20000`
   - `realpath_cache_size=8192K`
   - `realpath_cache_ttl=600`

### Etapa 3 - Reduzir custo do volume Windows

Status: pendente para imagem final de producao.

Para producao, nao montar o projeto inteiro como bind volume. Gerar imagem Docker com codigo copiado no build.

Para desenvolvimento, preferir rodar dentro do filesystem WSL/Linux em vez de `C:\Users\...`.

### Etapa 4 - Indices de crescimento

Status: aplicada.

Adicionar migration com indices compostos para historico:

- `(requested_at, id)`
- `(status, requested_at)`
- `(report_type, requested_at)`
- `(competence, requested_at)`

### Etapa 5 - Consultas de relatorios

Status: pendente de tuning fino na base externa.

As consultas reais funcionam, mas Cartao e Debito tiveram probes limitados mais lentos que os demais. Recomenda-se avaliar `EXPLAIN` na base externa e indices em:

- `medicos_grupospgto(ref_grupo, ref_forma_pgto, crm)`
- `novo_contas_receber(crm, tipo, data_geracao)`
- `novos_lancamentos(crm, competencia, id)`

## Prioridade

1. Concluido: PHP-FPM/OPcache + `APP_DEBUG=false`.
2. Concluido: Redis para cache/sessao.
3. Concluido: indices compostos no historico.
4. Pendente: evitar bind mount em producao.
5. Pendente: tuning das queries externas.

## Alteracoes aplicadas

- `docker/php/Dockerfile`: instalacao da extensao Redis e copia das configs de producao.
- `docker/php/conf.d/production.ini`: OPcache, realpath cache e limites PHP.
- `docker/php/php-fpm.d/production.conf`: `pm.max_children=20` e pool dinamico ajustado.
- `.env` e `.env.example`: `APP_ENV=production`, `APP_DEBUG=false`, Redis para cache/sessao e `LOG_LEVEL=warning`.
- `database/migrations/2026_08_03_000000_add_performance_indexes_to_financial_report_histories_table.php`: indices compostos do historico.

## Validacoes pos-correcao

- Extensao `redis`: ativa.
- OPcache: ativo, `validate_timestamps=Off`, `memory_consumption=256`, `max_accelerated_files=20000`.
- Ambiente Laravel: `production`, debug `OFF`.
- Migration de indices: executada.
- Cache Laravel em Redis: OK.
- `php artisan test`: 12 testes passaram, 35 assertions.
- `npm run test -- --run`: 12 testes passaram.
- `npm run build`: OK.
