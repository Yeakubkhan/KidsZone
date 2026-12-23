<?php

namespace App\Services;

use App\Models\Order;
use App\Support\ShopSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * bKash Tokenized Checkout client.
 *
 * Flow: grant token -> create payment (customer is redirected to the
 * returned bkashURL) -> bKash redirects back to our callback -> execute
 * payment (falling back to query payment) -> verify amount/invoice ->
 * only then is the order marked paid.
 *
 * Demo/sandbox mode is on by default and falls back to the public bKash
 * sandbox demo credentials from config/bkash.php when no .env credentials
 * are set. Live mode requires real merchant credentials in .env; demo
 * credentials are never used live.
 *
 * Admin -> Settings toggles (bkash_enabled / bkash_sandbox) override the
 * config defaults when they have been saved.
 */
class BkashService
{
    public function isEnabled(): bool
    {
        $setting = ShopSettings::get('bkash_enabled');
        if ($setting !== null && $setting !== '') {
            return filter_var($setting, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) config('bkash.enabled', true);
    }

    public function isSandbox(): bool
    {
        $setting = ShopSettings::get('bkash_sandbox');
        if ($setting !== null && $setting !== '') {
            return filter_var($setting, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) config('bkash.sandbox', true);
    }

    /** Credentials in use (env values, or sandbox demo fallback). */
    public function credentials(): array
    {
        $credentials = [
            'app_key' => (string) config('bkash.app_key'),
            'app_secret' => (string) config('bkash.app_secret'),
            'username' => (string) config('bkash.username'),
            'password' => (string) config('bkash.password'),
        ];

        if ($this->isSandbox() && in_array('', $credentials, true)) {
            // Public sandbox demo credentials - sandbox only, never live.
            return (array) config('bkash.demo_credentials', []);
        }

        return $credentials;
    }

    public function usingDemoCredentials(): bool
    {
        return $this->isSandbox()
            && in_array('', [
                (string) config('bkash.app_key'),
                (string) config('bkash.app_secret'),
                (string) config('bkash.username'),
                (string) config('bkash.password'),
            ], true);
    }

    public function isConfigured(): bool
    {
        return ! in_array('', $this->credentials(), true);
    }

    /** Gateway can be offered at checkout right now. */
    public function isAvailable(): bool
    {
        return $this->isEnabled() && $this->isConfigured();
    }

    public function modeLabel(): string
    {
        return $this->isSandbox() ? 'Demo (Sandbox)' : 'Live';
    }

    public function baseUrl(): string
    {
        return rtrim((string) ($this->isSandbox()
            ? config('bkash.sandbox_base_url')
            : config('bkash.live_base_url')), '/');
    }

    /**
     * Create a bKash payment for an order.
     *
     * @return array{paymentID: string, bkashURL: string, ...}
     *
     * @throws BkashException
     */
    public function createPayment(Order $order): array
    {
        $response = $this->authorizedRequest('post', '/tokenized/checkout/create', [
            'mode' => '0011',
            'payerReference' => preg_replace('/\D+/', '', (string) $order->phone) ?: (string) $order->phone,
            'callbackURL' => route('bkash.callback'),
            'amount' => number_format((float) $order->total, 2, '.', ''),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $order->order_number,
        ], $order);

        if (empty($response['paymentID']) || empty($response['bkashURL'])) {
            throw new BkashException('bKash did not return a payment link. Please try again.');
        }

        return $response;
    }

    /**
     * Execute (complete) a payment after the customer returns from bKash.
     *
     * @throws BkashException
     */
    public function executePayment(string $paymentId, ?Order $order = null): array
    {
        return $this->authorizedRequest('post', '/tokenized/checkout/execute', ['paymentID' => $paymentId], $order);
    }

    /**
     * Query the current state of a payment (used when execute is ambiguous).
     *
     * @throws BkashException
     */
    public function queryPayment(string $paymentId, ?Order $order = null): array
    {
        return $this->authorizedRequest('post', '/tokenized/checkout/payment/status', ['paymentID' => $paymentId], $order);
    }

    /**
     * Refund a completed bKash payment in full.
     *
     * @throws BkashException
     */
    public function refund(Order $order, ?string $reason = null): array
    {
        $response = $this->authorizedRequest('post', '/tokenized/checkout/payment/refund', [
            'paymentID' => $order->gateway_payment_id,
            'trxID' => $order->gateway_trx_id,
            'amount' => number_format((float) $order->total, 2, '.', ''),
            'sku' => $order->order_number,
            'reason' => $reason ?: 'Refund for order '.$order->order_number,
        ], $order);

        if (($response['transactionStatus'] ?? null) !== 'Completed') {
            throw new BkashException($this->errorMessage($response, 'bKash refund was not completed.'));
        }

        return $response;
    }

    /**
     * Verify an execute/query response really pays this order in full.
     * Returns null when verified, or a human-readable mismatch reason.
     */
    public function verifyCompleted(array $response, Order $order): ?string
    {
        if (($response['transactionStatus'] ?? null) !== 'Completed') {
            return 'bKash payment is not completed.';
        }
        if (isset($response['amount'])
            && number_format((float) $response['amount'], 2, '.', '') !== number_format((float) $order->total, 2, '.', '')) {
            return 'Paid amount does not match the order total.';
        }
        if (! empty($response['merchantInvoiceNumber'])
            && $response['merchantInvoiceNumber'] !== $order->order_number) {
            return 'bKash invoice number does not match this order.';
        }
        if (! empty($response['currency']) && strtoupper((string) $response['currency']) !== 'BDT') {
            return 'bKash payment currency is not BDT.';
        }

        return null;
    }

    /**
     * Grant (or reuse the cached) bKash id_token.
     *
     * @throws BkashException
     */
    public function grantToken(bool $forceRefresh = false): string
    {
        if (! $this->isConfigured()) {
            throw new BkashException($this->isSandbox()
                ? 'bKash gateway is not configured.'
                : 'bKash live credentials are missing. Add BKASH_APP_KEY, BKASH_APP_SECRET, BKASH_USERNAME and BKASH_PASSWORD to .env.');
        }

        $cacheKey = $this->tokenCacheKey();
        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && ! empty($cached['token']) && ($cached['expires_at'] ?? 0) > time() + 30) {
                return $cached['token'];
            }
        }

        $credentials = $this->credentials();

        try {
            $response = Http::timeout(30)
                ->acceptJson()
                ->withHeaders([
                    'username' => $credentials['username'],
                    'password' => $credentials['password'],
                ])
                ->post($this->baseUrl().'/tokenized/checkout/token/grant', [
                    'app_key' => $credentials['app_key'],
                    'app_secret' => $credentials['app_secret'],
                ]);
        } catch (ConnectionException $e) {
            Log::warning('bKash grant token connection failed', ['sandbox' => $this->isSandbox()]);
            throw new BkashException('Could not connect to bKash. Please try again.');
        }

        $data = (array) $response->json();
        if (! $response->successful() || empty($data['id_token'])) {
            Log::warning('bKash grant token failed', [
                'sandbox' => $this->isSandbox(),
                'http_status' => $response->status(),
                'error' => $this->errorMessage($data, 'unknown'),
            ]);
            throw new BkashException('bKash authentication failed. Please check the gateway credentials.');
        }

        $expiresIn = max(120, (int) ($data['expires_in'] ?? 3600));
        Cache::put($cacheKey, [
            'token' => $data['id_token'],
            'expires_at' => time() + $expiresIn,
        ], $expiresIn - 60);

        return $data['id_token'];
    }

    /**
     * Authenticated bKash API request with one token-refresh retry on
     * auth failure.
     *
     * @throws BkashException
     */
    private function authorizedRequest(string $method, string $path, array $payload = [], ?Order $order = null): array
    {
        $credentials = $this->credentials();

        foreach ([false, true] as $retry) {
            $token = $this->grantToken($retry);

            try {
                $request = Http::timeout(30)
                    ->acceptJson()
                    ->withHeaders([
                        'authorization' => $token,
                        'x-app-key' => $credentials['app_key'],
                    ]);
                $response = $method === 'get'
                    ? $request->get($this->baseUrl().$path)
                    : $request->post($this->baseUrl().$path, $payload);
            } catch (ConnectionException) {
                Log::warning('bKash API connection failed', [
                    'path' => $path,
                    'sandbox' => $this->isSandbox(),
                    'order' => $order?->order_number,
                ]);
                throw new BkashException('Could not connect to bKash. Please try again.');
            }

            $data = (array) $response->json();

            if ($response->status() === 401 && ! $retry) {
                Cache::forget($this->tokenCacheKey());
                continue;
            }

            if (! $response->successful() || $this->isErrorResponse($data)) {
                Log::warning('bKash API request failed', [
                    'path' => $path,
                    'sandbox' => $this->isSandbox(),
                    'order' => $order?->order_number,
                    'http_status' => $response->status(),
                    'error' => $this->errorMessage($data, 'unknown'),
                ]);
                throw new BkashException($this->errorMessage($data, 'bKash payment request failed. Please try again.'));
            }

            return $data;
        }

        throw new BkashException('bKash authentication failed. Please try again.');
    }

    private function isErrorResponse(array $data): bool
    {
        if (! empty($data['errorCode']) || ! empty($data['errorMessage'])) {
            return true;
        }

        // Tokenized checkout returns statusCode "0000" on success.
        return isset($data['statusCode']) && (string) $data['statusCode'] !== '0000'
            && empty($data['paymentID']) && empty($data['trxID']);
    }

    private function errorMessage(array $data, string $fallback): string
    {
        foreach (['errorMessage', 'statusMessage', 'message'] as $key) {
            if (! empty($data[$key]) && is_string($data[$key])) {
                return $data[$key];
            }
        }

        return $fallback;
    }

    private function tokenCacheKey(): string
    {
        return 'bkash_token_'.($this->isSandbox() ? 'sandbox' : 'live')
            .'_'.md5((string) ($this->credentials()['app_key'] ?? ''));
    }
}
