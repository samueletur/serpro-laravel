<?php

namespace Serpro\ConsultaCpf;

use GuzzleHttp\Client;
use Illuminate\Support\ServiceProvider;

class SerproConsultaCpfServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/serpro-consulta-cpf.php', 'serpro-consulta-cpf');

        $this->app->singleton(SerproConsultaCpfClient::class, function ($app): SerproConsultaCpfClient {
            $config = $app['config']->get('serpro-consulta-cpf', []);

            return new SerproConsultaCpfClient(
                http: new Client([
                    'timeout' => (float) ($config['timeout'] ?? 15),
                ]),
                consumerKey: (string) ($config['consumer_key'] ?? ''),
                consumerSecret: (string) ($config['consumer_secret'] ?? ''),
                tokenUrl: (string) ($config['token_url'] ?? 'https://gateway.apiserpro.serpro.gov.br/token'),
                baseUrl: (string) ($config['base_url'] ?? ''),
                apiPrefix: (string) ($config['api_prefix'] ?? '/v1'),
                accept: (string) ($config['accept'] ?? 'application/json'),
            );
        });

        $this->app->alias(SerproConsultaCpfClient::class, 'serpro.consulta-cpf');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/serpro-consulta-cpf.php' => config_path('serpro-consulta-cpf.php'),
        ], 'serpro-consulta-cpf-config');
    }
}
