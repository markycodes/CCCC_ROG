<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use LogicException;

class CloudflareTurnstile
{
    private const SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function enabled(): bool
    {
        return (bool) config('services.cloudflare_turnstile.enabled');
    }

    public function siteKey(): ?string
    {
        $siteKey = config('services.cloudflare_turnstile.site_key');

        return is_string($siteKey) && $siteKey !== '' ? $siteKey : null;
    }

    public function ensureConfigured(): void
    {
        if (! $this->enabled()) {
            return;
        }

        if ($this->siteKey() === null || blank(config('services.cloudflare_turnstile.secret_key'))) {
            throw new LogicException('Cloudflare Turnstile is enabled but its site key or secret key is missing.');
        }
    }

    public function verify(string $token, ?string $ipAddress, string $expectedHostname): bool
    {
        $this->ensureConfigured();

        $payload = [
            'secret' => config('services.cloudflare_turnstile.secret_key'),
            'response' => $token,
        ];

        if ($ipAddress !== null) {
            $payload['remoteip'] = $ipAddress;
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(3)
                ->timeout(5)
                ->post(self::SITEVERIFY_URL, $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Cloudflare Turnstile verification could not reach Cloudflare.', [
                'exception' => $exception::class,
                'reason' => $exception->getMessage(),
            ]);

            return false;
        }

        if (! $response->successful()) {
            Log::warning('Cloudflare Turnstile verification returned an unsuccessful HTTP status.', [
                'status' => $response->status(),
            ]);

            return false;
        }

        $result = $response->json();

        if (! is_array($result) || ! array_key_exists('success', $result)) {
            Log::warning('Cloudflare Turnstile verification returned an invalid response.');

            return false;
        }

        if ($result['success'] !== true) {
            $errorCodes = $result['error-codes'] ?? [];
            Log::notice('Cloudflare Turnstile rejected the login token.', [
                'error_codes' => is_array($errorCodes) ? $errorCodes : [],
            ]);

            return false;
        }

        if (($result['action'] ?? null) !== 'login') {
            Log::warning('Cloudflare Turnstile verification action did not match login.', [
                'action' => $result['action'] ?? null,
            ]);

            return false;
        }

        $responseHostname = $result['hostname'] ?? null;

        if (! is_string($responseHostname) || ! hash_equals(strtolower($expectedHostname), strtolower($responseHostname))) {
            Log::warning('Cloudflare Turnstile hostname did not match the login request.', [
                'expected_hostname' => $expectedHostname,
                'response_hostname' => is_string($responseHostname) ? $responseHostname : null,
            ]);

            return false;
        }

        return true;
    }
}
