<?php

namespace Serpro\ConsultaCpf;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Serpro\ConsultaCpf\Exceptions\InvalidCpfException;
use Serpro\ConsultaCpf\Exceptions\SerproConsultaCpfException;

class SerproConsultaCpfClient
{
    private ?string $accessToken = null;

    private int $tokenExpiresAt = 0;

    public function __construct(
        private readonly ClientInterface $http,
        private readonly string $consumerKey,
        private readonly string $consumerSecret,
        private readonly string $tokenUrl,
        private readonly string $baseUrl,
        private readonly string $apiPrefix = '/v2',
        private readonly string $accept = 'application/json'
    ) {
    }

    /**
     * Consulta dados cadastrais de um CPF.
     *
     * @param  array<string, string>  $query  Parâmetros de query string adicionais
     * @param  array<string, string>  $headers  Headers adicionais; Authorization e Accept são sempre definidos pelo pacote
     *
     * @throws InvalidCpfException
     * @throws SerproConsultaCpfException
     */
    public function consultaCpf(string $cpf, array $query = [], array $headers = []): array
    {
        $normalizedCpf = $this->normalizeCpf($cpf);

        return $this->performCpfRequest($normalizedCpf, $query, $headers);
    }

    /**
     * Solicita um novo token OAuth2 no gateway SERPRO.
     *
     * @throws SerproConsultaCpfException
     */
    public function requestToken(bool $forceRefresh = false): array
    {
        if (! $forceRefresh && $this->hasValidToken()) {
            return [
                'access_token' => $this->accessToken,
                'expires_at' => $this->tokenExpiresAt,
            ];
        }

        if ($this->consumerKey === '' || $this->consumerSecret === '') {
            throw new SerproConsultaCpfException(
                'Consumer Key/Secret não configurados. Defina SERPRO_CONSUMER_KEY e SERPRO_CONSUMER_SECRET.'
            );
        }

        try {
            $response = $this->http->request('POST', $this->tokenUrl, [
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode("{$this->consumerKey}:{$this->consumerSecret}"),
                    'Content-Type' => 'application/x-www-form-urlencoded',
                    'Accept' => 'application/json',
                ],
                'form_params' => [
                    'grant_type' => 'client_credentials',
                ],
            ]);
        } catch (GuzzleException $e) {
            throw new SerproConsultaCpfException('Falha ao solicitar token SERPRO.', 0, $e);
        }

        $payload = $this->decodeJson((string) $response->getBody(), 'Token inválido retornado pela SERPRO.');

        if (! isset($payload['access_token']) || ! is_string($payload['access_token'])) {
            throw new SerproConsultaCpfException('Resposta de token sem campo access_token.');
        }

        $expiresIn = isset($payload['expires_in']) && is_numeric($payload['expires_in'])
            ? (int) $payload['expires_in']
            : 3600;

        // Renova alguns segundos antes para reduzir risco de corrida.
        $this->accessToken = $payload['access_token'];
        $this->tokenExpiresAt = time() + max($expiresIn - 30, 1);

        return [
            'access_token' => $this->accessToken,
            'expires_at' => $this->tokenExpiresAt,
        ];
    }

    /**
     * @throws SerproConsultaCpfException
     */
    private function performCpfRequest(string $cpf, array $query, array $headers): array
    {
        if ($this->baseUrl === '') {
            throw new SerproConsultaCpfException('Base URL da API não configurada. Defina SERPRO_CPF_BASE_URL.');
        }

        $token = $this->requestToken()['access_token'];

        try {
            $response = $this->http->request('GET', $this->buildCpfPath($cpf), [
                'base_uri' => rtrim($this->baseUrl, '/') . '/',
                'headers' => $this->buildRequestHeaders($token, $headers),
                'query' => $query,
            ]);
        } catch (GuzzleException $e) {
            $statusCode = $this->extractStatusCode($e);

            if ($statusCode === 401) {
                // Retry único para casos de token expirado.
                $token = $this->requestToken(true)['access_token'];

                try {
                    $retry = $this->http->request('GET', $this->buildCpfPath($cpf), [
                        'base_uri' => rtrim($this->baseUrl, '/') . '/',
                        'headers' => $this->buildRequestHeaders($token, $headers),
                        'query' => $query,
                    ]);

                    return $this->decodeJson((string) $retry->getBody(), 'Resposta inválida na consulta CPF.');
                } catch (GuzzleException $retryException) {
                    throw new SerproConsultaCpfException('Falha ao consultar CPF na SERPRO após renovar token.', 0, $retryException);
                }
            }

            throw new SerproConsultaCpfException('Falha ao consultar CPF na SERPRO.', 0, $e);
        }

        return $this->decodeJson((string) $response->getBody(), 'Resposta inválida na consulta CPF.');
    }

    private function hasValidToken(): bool
    {
        return is_string($this->accessToken) && $this->accessToken !== '' && time() < $this->tokenExpiresAt;
    }

    private function normalizeCpf(string $cpf): string
    {
        $numbers = preg_replace('/\D+/', '', $cpf) ?? '';

        if (strlen($numbers) !== 11) {
            throw new InvalidCpfException('CPF inválido. Informe exatamente 11 dígitos.');
        }

        return $numbers;
    }

    private function buildCpfPath(string $cpf): string
    {
        return ltrim(trim($this->apiPrefix, '/') . '/cpf/' . $cpf, '/');
    }

    /**
     * @param  array<string, string>  $customHeaders
     * @return array<string, string>
     */
    private function buildRequestHeaders(string $token, array $customHeaders): array
    {
        return array_merge($customHeaders, [
            'Authorization' => "Bearer {$token}",
            'Accept' => $this->accept,
        ]);
    }

    /**
     * @throws SerproConsultaCpfException
     */
    private function decodeJson(string $json, string $errorMessage): array
    {
        try {
            /** @var array $payload */
            $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

            return $payload;
        } catch (\JsonException $e) {
            throw new SerproConsultaCpfException($errorMessage, 0, $e);
        }
    }

    private function extractStatusCode(GuzzleException $e): ?int
    {
        if ($e instanceof RequestException && $e->getResponse() !== null) {
            return $e->getResponse()->getStatusCode();
        }

        return null;
    }
}
