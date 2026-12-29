<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PaymentController extends Controller
{
    public function notification(Request $request, OrderService $orderService)
    {
        $signature = hash('sha512',
            $request->order_id.$request->status_code.
            $request->gross_amount.config('midtrans.server_key'));

        abort_unless(hash_equals($signature, (string) $request->signature_key), 403);

        $status = $request->transaction_status;
        $lunas = $status === 'settlement'
            || ($status === 'capture' && $request->fraud_status === 'accept');

        if (! $lunas) {
            return response()->json(['message' => 'OK']);
        }

        DB::transaction(function () use ($request, $orderService) {
            $pesanan = Pesanan::where('kode_pesanan', $request->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($pesanan->status, [
                Pesanan::STATUS_DIBAYAR,
                Pesanan::STATUS_DIPROSES,
                Pesanan::STATUS_SIAP_AMBIL,
                Pesanan::STATUS_SELESAI,
            ], true)) {
                return;
            }

            if ($pesanan->status === Pesanan::STATUS_DIBATALKAN) {
                Log::warning("Dibayar setelah dibatalkan: {$pesanan->kode_pesanan}");

                return;
            }

            try {
                $orderService->confirmPayment($pesanan, null, $pesanan->user_id);
            } catch (RuntimeException $e) {
                Log::error("Konfirmasi gagal {$pesanan->kode_pesanan}: {$e->getMessage()}");
            }
        });

        return response()->json(['message' => 'OK']);
    }
}