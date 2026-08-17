# Docker

Servicos:

- `app`: PHP 8.4 FPM com extensoes `pdo`, `pdo_mysql`, `mbstring`, `bcmath`, `intl`, `zip`, `gd`, `opcache` e `pcntl`.
- `nginx`: publica `http://localhost:8080`.
- `node`: instala dependencias frontend, compila assets e permanece ativo.
- `node-dev`: perfil opcional para Vite hot reload em `http://localhost:5173`.
- `mysql`: banco local opcional de desenvolvimento.
- `redis`: preparado para filas futuras.
- `queue`: worker Laravel para processar relatorios em fila `database`.

Comandos:

```bash
docker compose build
docker compose up -d
docker compose ps
docker compose logs -f
docker compose logs -f queue
docker compose down
docker compose down
docker compose build --no-cache
docker compose up -d
```

O banco externo da Fase 2 nao e acessado pelo Docker da Fase 1.

Credenciais do MySQL local devem ficar somente no `.env`. O `docker-compose.yml` usa variaveis de ambiente e nao contem senha fixa.

No `docker compose up -d`, o servico `node` executa `npm run build` e mantem o container ativo. Para hot reload, execute manualmente `docker compose --profile dev run --rm --service-ports node-dev`.

O processamento assincrono usa o servico `queue`. Se o relatorio ficar em `PENDING`, verifique `docker compose logs -f queue` e confirme se a migration `jobs` foi executada.
