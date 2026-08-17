<?php

return [
    'pix_source' => env('REPORTS_PIX_SOURCE', 'reference'),
    'delegacia_source' => env('REPORTS_DELEGACIA_SOURCE', 'reference'),
    'boleto_source' => env('REPORTS_BOLETO_SOURCE', 'reference'),
    'cartao_source' => env('REPORTS_CARTAO_SOURCE', 'reference'),
    'debito_source' => env('REPORTS_DEBITO_SOURCE', 'reference'),
    'delegacia_formed_discount_limit_date' => env('REPORTS_DELEGACIA_FORMED_DISCOUNT_LIMIT_DATE', '2026-05-06'),
    'query_timeout_ms' => env('REPORTS_DB_QUERY_TIMEOUT_MS', 60000),
];
