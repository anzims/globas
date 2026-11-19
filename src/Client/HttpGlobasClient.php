<?php

declare(strict_types=1);

namespace Anzims\Globas\Client;

use Anzims\Globas\Contracts\AccessTokenProvider;
use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\Envelope;
use Anzims\Globas\Exceptions\ApiException;
use Anzims\Globas\Exceptions\AuthenticationException;
use Anzims\Globas\Exceptions\InvalidResponseException;
use Anzims\Globas\Exceptions\RateLimitExceededException;
use Anzims\Globas\Exceptions\TransportException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Psr\Log\LoggerInterface;

/**
 * Транспорт к REST API Глобас.
 *
 * Повторы — только ConnectionException, 429 и 5xx; заказ справки не повторяется.
 * 401 — сброс токена и ровно один повтор; 403 — запрет доступа, а не протухший токен.
 */
final class HttpGlobasClient implements GlobasClient
{
    public function __construct(
        private readonly Factory $http,
        private readonly AccessTokenProvider $tokens,
        private readonly HttpClientSettings $settings,
        private readonly string $baseUrl,
        private readonly string $apiVersion = '1.9',
        private readonly string $language = 'Russian',
        private readonly string $country = 'Russia',
        private readonly ?RequestThrottle $throttle = null,
        private readonly ?LoggerInterface $logger = null,
    ) {}

    public function section(SectionRequest $request): array
    {
        $base = [
            'language' => $request->language ?? $this->language,
            'country' => $this->country,
        ];

        // Служебные секции (подписка, заказы, тарифный период) — без компании.
        if ($request->companyId !== '') {
            $base['companyId'] = $request->companyId;
        }

        $body = array_merge($base, $request->body);

        return $this->send($request->endpoint, $body);
    }

    public function raw(Endpoint $endpoint, array $body = []): array
    {
        return $this->send($endpoint, $body);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function send(Endpoint $endpoint, array $body): array
    {
        $started = microtime(true);
        $response = $this->dispatch($endpoint, $body);

        $this->logger?->info('globas.request', [
            'endpoint' => $endpoint->value,
            'status' => $response->status(),
            'ms' => (int) round((microtime(true) - $started) * 1000),
        ]);

        // Заказ справки: 400 с commentRu — нормальный исход, а не сбой.
        if ($endpoint === Endpoint::PutArrestsOfAccounts && $response->status() === 400) {
            return $this->decode($endpoint, $response);
        }

        $this->ensureSuccessful($endpoint, $response);

        return $this->decode($endpoint, $response);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function dispatch(Endpoint $endpoint, array $body): Response
    {
        $attempts = $endpoint->isRetryable() ? max(1, $this->settings->retryTimes) : 1;
        $lastFailure = null;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $this->throttle?->hit();

            try {
                $response = $this->request($endpoint, $body, $this->tokens->token());
            } catch (ConnectionException $e) {
                $lastFailure = $e;

                if ($attempt < $attempts) {
                    $this->pause();

                    continue;
                }

                throw new TransportException('Глобас недоступен: '.$e->getMessage(), 0, $e);
            }

            if ($response->status() === 401) {
                $this->tokens->forget();
                $response = $this->request($endpoint, $body, $this->tokens->token());
            }

            if ($this->isRetryableFailure($response) && $attempt < $attempts) {
                $this->pause();

                continue;
            }

            return $response;
        }

        throw new TransportException('Глобас не ответил после '.$attempts.' попыток', 0, $lastFailure);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function request(Endpoint $endpoint, array $body, string $token): Response
    {
        $options = array_filter([
            'timeout' => $this->settings->timeout,
            'connect_timeout' => $this->settings->connectTimeout,
            'proxy' => $this->settings->proxy,
        ], fn (mixed $value): bool => $value !== null);

        $request = $this->http
            ->withOptions($options)
            ->withHeaders([
                'accessKey' => $token,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ]);

        $url = $endpoint->url($this->baseUrl, $this->apiVersion);

        // Подписка — GET без тела; POST на эти пути API не принимает.
        return $endpoint->httpMethod() === 'GET'
            ? $request->get($url)
            : $request->post($url, $body);
    }

    private function isRetryableFailure(Response $response): bool
    {
        return $response->status() === 429 || $response->serverError();
    }

    private function pause(): void
    {
        if ($this->settings->retrySleepMs > 0) {
            usleep($this->settings->retrySleepMs * 1000);
        }
    }

    private function ensureSuccessful(Endpoint $endpoint, Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $comment = $this->apiComment($response);
        $message = 'Глобас: '.$endpoint->value.' — HTTP '.$response->status().($comment !== null ? ': '.$comment : '');

        throw match (true) {
            $response->status() === 401,
            $response->status() === 403 => new AuthenticationException($message),
            $response->status() === 429 => new RateLimitExceededException($message),
            default => new ApiException($message, $response->status(), $comment),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Endpoint $endpoint, Response $response): array
    {
        $json = $response->json();

        if (! is_array($json)) {
            throw new InvalidResponseException('Глобас: '.$endpoint->value.' — ответ не JSON');
        }

        $payloadKey = $endpoint->payloadKey();

        if ($payloadKey !== null) {
            $payload = $json[$payloadKey] ?? null;

            // 200 без полезной нагрузки — пустая секция, а не ошибка:
            // так приходят, например, ИП и компании без данных раздела.
            if ($payload === null) {
                return [];
            }

            if (! is_array($payload)) {
                throw new InvalidResponseException(
                    'Глобас: '.$endpoint->value.' — в ответе нет ключа '.$payloadKey,
                );
            }

            return $payload;
        }

        if ($endpoint->envelope() === Envelope::Data) {
            $data = $json['data'] ?? null;

            if ($data === null) {
                return [];
            }

            if (! is_array($data)) {
                throw new InvalidResponseException('Глобас: '.$endpoint->value.' — в ответе нет data');
            }

            return $data;
        }

        return $json;
    }

    private function apiComment(Response $response): ?string
    {
        $json = $response->json();

        if (is_array($json)) {
            foreach (['commentRu', 'comment'] as $key) {
                $comment = $json[$key] ?? null;

                if (is_string($comment) && $comment !== '') {
                    return $comment;
                }
            }
        }

        $header = $response->header('commentRu');

        return $header !== '' ? $header : null;
    }
}
