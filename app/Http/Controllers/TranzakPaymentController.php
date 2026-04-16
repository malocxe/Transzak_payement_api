<?php

namespace App\Http\Controllers;

use App\Services\TranzakService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class TranzakPaymentController extends Controller
{
    public function __construct(private readonly TranzakService $tranzakService)
    {
    }

    public function config(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->tranzakService->paymentDefaults(),
        ]);
    }

    public function pay(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mobile_wallet_number' => ['required', 'string', 'min:9', 'max:20'],
        ]);

        return $this->execute(function () use ($validated): array {
            return $this->tranzakService->createMobileWalletCharge($validated['mobile_wallet_number']);
        });
    }

    public function paymentStatus(string $requestId): JsonResponse
    {
        return $this->execute(function () use ($requestId): array {
            return $this->tranzakService->getPaymentStatus($requestId);
        });
    }

    public function withdraw(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mobile_wallet_number' => ['required', 'string', 'min:9', 'max:20'],
            'account_name' => ['nullable', 'string', 'max:100'],
        ]);

        return $this->execute(function () use ($validated): array {
            return $this->tranzakService->transferToMobileWallet(
                $validated['mobile_wallet_number'],
                $validated['account_name'] ?? null,
            );
        });
    }

    public function withdrawStatus(string $transferId): JsonResponse
    {
        return $this->execute(function () use ($transferId): array {
            return $this->tranzakService->getTransferStatus($transferId);
        });
    }

    private function execute(callable $callback): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'data' => $callback(),
            ]);
        } catch (Throwable $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}
