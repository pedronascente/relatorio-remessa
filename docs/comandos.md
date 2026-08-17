# Comandos

## Criacao do Laravel

```bash
composer create-project laravel/laravel _laravel_seed "10.*"
```

O projeto foi criado em pasta temporaria porque a raiz ja continha `referencia`.

## Dependencias frontend

```bash
npm install vue@3 @vitejs/plugin-vue typescript vitest @vue/test-utils jsdom lucide-vue-next
npm uninstall lucide-vue-next
npm install @lucide/vue
npm install -D vue-tsc
```

`@lucide/vue` fornece icones; Vitest, Vue Test Utils e jsdom cobrem testes de componentes; `vue-tsc` valida TypeScript.

## Artisan e Composer

```bash
php artisan route:list
php artisan optimize:clear
php artisan config:clear
php artisan cache:clear
php artisan view:clear
composer install
composer dump-autoload
```

## Node

```bash
npm install
npm run dev
npm run build
npm run test
```

## Docker

```bash
docker compose build
docker compose up -d
docker compose ps
docker compose logs -f
docker compose down
```

## Vite com hot reload

```bash
docker compose --profile dev run --rm --service-ports node-dev
```
