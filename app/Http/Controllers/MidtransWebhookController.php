<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    public function handle(
        Request $request,
        MidtransService $midtransService,
        OrderService $orderService,
        StockService $stockService,
    ): JsonResponse {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');
        $transactionStatus = (string) $request->input('transaction_status', '');
        $transactionId = (string) $request->input('transaction_id', '');

        if (! $midtransService->isValidSignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $pesanan = Pesanan::query()
            ->where('midtrans_order_id', $orderId)
            ->orWhere('kode_pesanan', $orderId)
            ->first();

        if (! $pesanan) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        $pesanan->update([
            'midtrans_transaction_id' => $transactionId !== '' ? $transactionId : $pesanan->midtrans_transaction_id,
            'midtrans_status' => $transactionStatus !== '' ? $transactionStatus : $pesanan->midtrans_status,
        ]);

        if (in_array($transactionStatus, ['settlement', 'capture'], true)) {
            $orderService->confirmPayment($pesanan);
        } elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
            DB::transaction(function () use ($pesanan, $stockService): void {
                $locked = Pesanan::query()
                    ->whereKey($pesanan->id)
                    ->lockForUpdate()
                    ->with('details.menu.menuBahans')
                    ->first();

                if ($locked && $locked->status === Pesanan::STATUS_MENUNGGU_BAYAR) {
                    $stockService->releaseHeldStockForOrder($locked);
                    $locked->update(['status' => Pesanan::STATUS_DIBATALKAN]);
                }
            });
        }

        return response()->json(['message' => 'OK']);
    }
}
