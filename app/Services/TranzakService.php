<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TranzakService
{
    private const TOKEN_CACHE_KEY = 'tranzak.access_token';

    public function paymentDefaults(): array
    {
        return [
            'currencyCode' => config('services.tranzak.currency_code', 'XAF'),
            'productName' => config('services.tranzak.fake_product_name', 'Produit fictif AgroPair'),
            'amount' => (int) config('services.tranzak.fake_amount', 500),
            'sandboxMode' => (bool) config('services.tranzak.sandbox', true),
        ];
    }

    public function createMobileWalletCharge(string $mobileWalletNumber): array
    {
        $defaults = $this->paymentDefaults();
        $reference = $this->makeReference('pay');

        $response = $this->client()->post('/xp021/v1/request/create-mobile-wallet-charge', [
            'mobileWalletNumber' => $this->normalizePhoneNumber($mobileWalletNumber),
            'mchTransactionRef' => $reference,
            'amount' => $defaults['amount'],
            'currencyCode' => $defaults['currencyCode'],
            'description' => $defaults['productName'],
        ])->throw()->json();

        $this->ensureSuccess($response);

        return [
            'reference' => $reference,
            'requestId' => Arr::get($response, 'data.requestId'),
            'status' => Arr::get($response, 'data.status'),
            'message' => Arr::get($response, 'errorMsg', 'Paiement initie.'),
            'raw' => $response,
        ];
    }

    public function getPaymentStatus(string $requestId): array
    {
        $response = $this->client()->get('/xp021/v1/request/details', [
            'requestId' => $requestId,
        ])->throw()->json();

        $this->ensureSuccess($response);

        return Arr::get($response, 'data', []);
    }

    public function transferToMobileWallet(string $mobileWalletNumber, ?string $accountName = null): array
    {
        $defaults = $this->paymentDefaults();
        $reference = $this->makeReference('wd');

        $response = $this->client()->post('/xp021/v1/transfer/to-mobile-wallet', [
            'amount' => $defaults['amount'],
            'currencyCode' => $defaults['currencyCode'],
            'description' => 'Retrait fictif '.$defaults['productName'],
            'customTransactionRef' => $reference,
            'payeeAccountId' => $this->normalizePhoneNumber($mobileWalletNumber),
            'payeeAccountName' => $accountName ?: 'Client AgroPair',
            'payeeNote' => 'Retrait fictif depuis AgroPair',
            'verifyPayeeName' => false,
        ])->throw()->json();

        $this->ensureSuccess($response);

        return [
            'reference' => $reference,
            'transferId' => Arr::get($response, 'data.transferId'),
            'status' => Arr::get($response, 'data.status'),
            'message' => Arr::get($response, 'errorMsg', 'Retrait initie.'),
            'raw' => $response,
        ];
    }

    public function getTransferStatus(string $transferId): array
    {
        $response = $this->client()->get('/xp021/v1/transfer/details', [
            'transferId' => $transferId,
        ])->throw()->json();

        $this->ensureSuccess($response);

        return Arr::get($response, 'data', []);
    }

    private function client(): PendingRequest
    {
        $this->ensureCredentials();

        return Http::baseUrl($this->baseUrl())
            ->acceptJson()
            ->asJson()
            ->withToken($this->getAccessToken())
            ->withHeaders([
                'X-App-ID' => config('services.tranzak.app_id', ''),
            ])
            ->timeout(30);
    }

    private function getAccessToken(): string
    {
        return Cache::store('file')->remember(self::TOKEN_CACHE_KEY, now()->addMinutes(90), function (): string {
            $response = Http::baseUrl($this->baseUrl())
                ->acceptJson()
                ->asJson()
                ->timeout(30)
                ->post('/auth/token', [
                    'appId' => config('services.tranzak.app_id'),
                    'appKey' => config('services.tranzak.app_key'),
                ])->throw()->json();

            $this->ensureSuccess($response);

            $token = Arr::get($response, 'data.token');

            if (! $token) {
                throw new RuntimeException('Token Tranzak introuvable dans la reponse.');
            }

            return $token;
        });
    }

    private function baseUrl(): string
    {
        return rtrim(config('services.tranzak.base_url', 'https://sandbox.dsapi.tranzak.me'), '/');
    }

    private function ensureSuccess(array $response): void
    {
        if (($response['success'] ?? false) === true) {
            return;
        }

        $message = $response['errorMsg'] ?? 'La requete Tranzak a echoue.';

        throw new RuntimeException($message);
    }

    private function makeReference(string $prefix): string
    {
        return sprintf('%s_%s_%s', $prefix, now()->format('YmdHis'), strtoupper(str()->random(6)));
    }

    private function ensureCredentials(): void
    {
        if (blank(config('services.tranzak.app_id')) || blank(config('services.tranzak.app_key'))) {
            throw new RuntimeException('Configure TRANZAK_APP_ID et TRANZAK_APP_KEY dans le fichier .env.');
        }
    }

    private function normalizePhoneNumber(string $phoneNumber): string
    {
        return preg_replace('/\D+/', '', $phoneNumber) ?? '';
    }
}
