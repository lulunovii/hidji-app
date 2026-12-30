<?php

namespace App\Services;

use App\Models\Pesanan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransService
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.midtrans.server_key')) !== '';
    }

    public function baseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    /**
     * Create a QRIS transaction on Midtrans and persist QR details on the order.
     *
     * @return array<string, mixed>
     */
    public function createQrisTransaction(Pesanan $pesanan): array
    {
        $serverKey = trim((string) config('services.midtrans.server_key'));
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $pesanan->loadMissing(['details', 'user']);

        $existingOrderId = trim((string) $pesanan->midtrans_order_id);
        $orderId = $existingOrderId !== '' ? $existingOrderId : $this->generateUniqueOrderId($pesanan);

        $data = $this->chargeQris($serverKey, $pesanan, $orderId);
        $statusCode = (string) ($data['status_code'] ?? '');

        // Retry once with a fresh unique order_id if Midtrans reports a conflict (406),
        // e.g. when local/serverless SQLite resets and reuses an old kode_pesanan.
        if ($statusCode === '406') {
            $orderId = $this->generateUniqueOrderId($pesanan);
            $data = $this->chargeQris($serverKey, $pesanan, $orderId);
            $statusCode = (string) ($data['status_code'] ?? '');
        }

        if (! in_array($statusCode, ['200', '201'], true)) {
            $message = (string) ($data['status_message'] ?? 'Gagal membuat transaksi QRIS.');
            throw new RuntimeException("Gagal memuat kode QRIS ({$statusCode}): {$message}");
        }

        $qrUrl = null;
        foreach (($data['actions'] ?? []) as $action) {
            if (($action['name'] ?? '') === 'generate-qr-code' && ! empty($action['url'])) {
                $qrUrl = (string) $action['url'];
                break;
            }
        }

        $pesanan->update([
            'midtrans_order_id' => (string) ($data['order_id'] ?? $orderId),
            'midtrans_transaction_id' => $data['transaction_id'] ?? null,
            'midtrans_qr_url' => $qrUrl,
            'midtrans_qr_string' => $data['qr_string'] ?? null,
            'midtrans_status' => $data['transaction_status'] ?? 'pending',
        ]);

        return $data;
    }

    private function generateUniqueOrderId(Pesanan $pesanan): string
    {
        return $pesanan->kode_pesanan.'-'.strtoupper(Str::random(6));
    }

    /**
     * @return array<string, mixed>
     */
    private function chargeQris(string $serverKey, Pesanan $pesanan, string $orderId): array
    {
        $itemDetails = $pesanan->details->map(fn ($detail) => [
            'id' => (string) ($detail->menu_id ?? $detail->id),
            'price' => (int) $detail->harga_satuan,
            'quantity' => (int) $detail->jumlah,
            'name' => mb_substr($detail->nama_menu_snapshot, 0, 50),
        ])->values()->all();

        $payload = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) $pesanan->total_harga,
            ],
            'qris' => [
                'acquirer' => 'gopay',
            ],
            'customer_details' => [
                'first_name' => mb_substr((string) ($pesanan->user?->name ?: 'Pelanggan Hidji'), 0, 50),
                'email' => $pesanan->user?->email ?: 'pelanggan@hidji.id',
            ],
        ];

        if (! empty($itemDetails)) {
            $payload['item_details'] = $itemDetails;
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->post("{$this->baseUrl()}/v2/charge", $payload);

        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('Respons layanan pembayaran tidak valid. Silakan coba lagi.');
        }

        return $data;
    }

    /**
     * Retrieve current transaction status from Midtrans.
     *
     * @return array<string, mixed>
     */
    public function getTransactionStatus(string $orderId): array
    {
        $serverKey = trim((string) config('services.midtrans.server_key'));
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->get("{$this->baseUrl()}/v2/{$orderId}/status");

        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('Respons status pembayaran tidak valid.');
        }

        $statusCode = (string) ($data['status_code'] ?? '');
        if ($statusCode === '404') {
            throw new RuntimeException('Transaksi pembayaran belum ditemukan.');
        }

        return $data;
    }

    public function isValidSignature(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $signatureKey,
    ): bool {
        $serverKey = trim((string) config('services.midtrans.server_key'));
        if ($serverKey === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }
}
