<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Credenciais SERPRO
    |--------------------------------------------------------------------------
    */
    'consumer_key' => env('SERPRO_CONSUMER_KEY'),
    'consumer_secret' => env('SERPRO_CONSUMER_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | URLs e endpoint
    |--------------------------------------------------------------------------
    */
    // Devem usar HTTPS e domínio *.serpro.gov.br (validado no boot do pacote).
    'token_url' => env('SERPRO_TOKEN_URL', 'https://gateway.apiserpro.serpro.gov.br/token'),
    'base_url' => env('SERPRO_CPF_BASE_URL', 'https://gateway.apiserpro.serpro.gov.br/consulta-cpf-df'),
    'api_prefix' => env('SERPRO_CPF_API_PREFIX', '/v2'),

    /*
    |--------------------------------------------------------------------------
    | Rede e headers
    |--------------------------------------------------------------------------
    */
    'timeout' => (float) env('SERPRO_TIMEOUT', 15),
    'accept' => env('SERPRO_ACCEPT', 'application/json'),
];
