<?php

namespace App\Services;

use App\Exceptions\ExternalAuthSessionExpiredException;
use Exception;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExternalApiClient
{
    private string $endpoint;

    public function __construct()
    {
        $this->endpoint = rtrim((string) config('services.rs.v1.endpoint'), '/');
    }

    /**
     * Send an authenticated request to the external API.
     *
     * Returns null on session, transport, or (when $throwOnHttpError is true) HTTP
     * errors. Pass $throwOnHttpError = false to receive 4xx/5xx responses so callers
     * can surface upstream validation messages.
     */
    public function request(string $method, string $path, array $options = [], bool $throwOnHttpError = true): ?Response
    {
        try {
            $this->validateSession();

            $cookie = session('external_auth_cookie');

            if (! $cookie) {
                throw new Exception('External authentication cookie missing.');
            }

            $domain = parse_url($this->endpoint, PHP_URL_HOST);
            $response = Http::baseUrl($this->endpoint)
                ->withCookies(['Authorization' => $cookie], $domain)
                ->withHeaders([
                    'User-Agent' => 'RSUI/'.config('app.version').' (dlts@nyu.edu)',
                    'Accept' => 'application/json',
                ])
                ->timeout(10)
                ->send($method, $path, $options);

            if ($throwOnHttpError) {
                $response->throw();
            }

            $this->refreshSessionCookie($response);

            return $response;
        } catch (Exception $exception) {
            Log::error('External API request failed.', [
                'method' => $method,
                'path' => $path,
                'exception' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    public function endpoint(): string
    {
        return $this->endpoint;
    }

    public function validateSession(): void
    {
        $expires = session('external_auth_expires');

        if (! $expires || now()->timestamp > $expires) {
            throw new ExternalAuthSessionExpiredException('External session has expired.');
        }
    }

    private function refreshSessionCookie(Response $response): void
    {
        $cookie = collect($response->cookies()->toArray())
            ->where('Name', 'Authorization')
            ->last();

        $authCookie = $cookie['Value'] ?? null;

        if (! $authCookie) {
            return;
        }

        session(['external_auth_cookie' => $authCookie]);

        if (! empty($cookie['Expires'])) {
            session(['external_auth_expires' => $cookie['Expires']]);
        }
    }
}
