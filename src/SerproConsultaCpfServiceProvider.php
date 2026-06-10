<?php

namespace Serpro\ConsultaCpf;

use GuzzleHttp\Client;
use Illuminate\Support\ServiceProvider;
use Serpro\ConsultaCpf\Exceptions\SerproConsultaCpfException;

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

        $config = $this->app['config']->get('serpro-consulta-cpf', []);

        $this->validateSerproUrl((string) ($config['token_url'] ?? ''), 'token_url');

        $baseUrl = (string) ($config['base_url'] ?? '');
        if ($baseUrl !== '') {
            $this->validateSerproUrl($baseUrl, 'base_url');
        }
    }

    /**
     * @throws SerproConsultaCpfException
     */
    private function validateSerproUrl(string $url, string $configKey): void
    {
        if ($url === '') {
            return;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if ($scheme !== 'https') {
            throw new SerproConsultaCpfException(
                "Configuração serpro-consulta-cpf.{$configKey} deve usar HTTPS."
            );
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            throw new SerproConsultaCpfException(
                "Configuração serpro-consulta-cpf.{$configKey} possui URL inválida."
            );
        }

        if ($host !== 'serpro.gov.br' && ! str_ends_with($host, '.serpro.gov.br')) {
            throw new SerproConsultaCpfException(
                "Configuração serpro-consulta-cpf.{$configKey} deve apontar para um domínio *.serpro.gov.br."
            );
        }
    }
}
