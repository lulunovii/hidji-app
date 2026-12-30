<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransQrisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Config::set('services.midtrans.server_key', 'SB-Mid-server-TESTKEY');
        Config::set('services.midtrans.client_key', 'SB-Mid-client-TESTKEY');
        Config::set('services.midtrans.is_production', false);
    }

    public function test_payment_page_creates_midtrans_qris_and_displays_qr(): void
    {
        $pelanggan = User::query()->where('email', 'rina@mail.com')->firstOrFail();
        $pesanan = Pesanan::query()->where('status', Pesanan::STATUS_MENUNGGU_BAYAR)->firstOrFail();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => fn ($request) => Http::response([
                'status_code' => '201',
                'status_message' => 'QRIS transaction is created',
                'transaction_id' => 'trx-qris-123',
                'order_id' => $request['transaction_details']['order_id'],
                'gross_amount' => number_format($pesanan->total_harga, 2, '.', ''),
                'payment_type' => 'qris',
                'transaction_status' => 'pending',
                'qr_string' => '00020101021226',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-qris-123/qr-code',
                    ],
                ],
            ], 201),
        ]);

        $this->actingAs($pelanggan)
            ->get("/pembayaran/{$pesanan->kode_pesanan}")
            ->assertStatus(200)
            ->assertSee('https://api.sandbox.midtrans.com/v2/qris/trx-qris-123/qr-code', false)
            ->assertSee('QRIS GERAI HIDJI UGM')
            ->assertSee('Salin URL QR')
            ->assertSee('Salin Kode')
            ->assertSee('Cek Status Pembayaran')
            ->assertDontSee('MIDTRANS SANDBOX')
            ->assertDontSee('Simulator Midtrans')
            ->assertDontSee('Status Midtrans')
            ->assertDontSee('Unggah Bukti Pembayaran');

        $pesanan->refresh();
        $this->assertSame('trx-qris-123', $pesanan->midtrans_transaction_id);
        $this->assertSame('pending', $pesanan->midtrans_status);
        $this->assertStringStartsWith($pesanan->kode_pesanan.'-', $pesanan->midtrans_order_id);
        $this->assertSame('https://api.sandbox.midtrans.com/v2/qris/trx-qris-123/qr-code', $pesanan->midtrans_qr_url);
    }

    public function test_payment_page_retries_with_new_order_id_on_406_conflict(): void
    {
        $pelanggan = User::query()->where('email', 'rina@mail.com')->firstOrFail();
        $pesanan = Pesanan::query()->where('status', Pesanan::STATUS_MENUNGGU_BAYAR)->firstOrFail();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::sequence()
                ->push([
                    'status_code' => '406',
                    'status_message' => 'The request could not be completed due to a conflict',
                ], 200)
                ->push([
                    'status_code' => '201',
                    'status_message' => 'QRIS transaction is created',
                    'transaction_id' => 'trx-qris-retry',
                    'order_id' => $pesanan->kode_pesanan.'-RETRY1',
                    'gross_amount' => number_format($pesanan->total_harga, 2, '.', ''),
                    'payment_type' => 'qris',
                    'transaction_status' => 'pending',
                    'qr_string' => '00020101021226',
                    'actions' => [
                        [
                            'name' => 'generate-qr-code',
                            'method' => 'GET',
                            'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-qris-retry/qr-code',
                        ],
                    ],
                ], 201),
        ]);

        $this->actingAs($pelanggan)
            ->get("/pembayaran/{$pesanan->kode_pesanan}")
            ->assertStatus(200)
            ->assertSee('https://api.sandbox.midtrans.com/v2/qris/trx-qris-retry/qr-code', false);

        $pesanan->refresh();
        $this->assertSame('trx-qris-retry', $pesanan->midtrans_transaction_id);
        $this->assertSame($pesanan->kode_pesanan.'-RETRY1', $pesanan->midtrans_order_id);
        Http::assertSentCount(2);
    }

    public function test_check_status_confirms_order_on_settlement(): void
    {
        $pelanggan = User::query()->where('email', 'rina@mail.com')->firstOrFail();
        $pesanan = Pesanan::query()->where('status', Pesanan::STATUS_MENUNGGU_BAYAR)->firstOrFail();
        $pesanan->update([
            'midtrans_order_id' => $pesanan->kode_pesanan,
            'midtrans_qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/test/qr-code',
            'midtrans_status' => 'pending',
        ]);

        $arabika = Bahan::query()->where('nama', 'Biji kopi')->firstOrFail();
        $initialFisik = $arabika->stok_fisik;

        Http::fake([
            "https://api.sandbox.midtrans.com/v2/{$pesanan->kode_pesanan}/status" => Http::response([
                'status_code' => '200',
                'transaction_id' => 'trx-qris-settled',
                'order_id' => $pesanan->kode_pesanan,
                'transaction_status' => 'settlement',
            ], 200),
        ]);

        $this->actingAs($pelanggan)
            ->post("/pembayaran/{$pesanan->kode_pesanan}/cek-status")
            ->assertRedirect("/pembayaran/{$pesanan->kode_pesanan}/konfirmasi");

        $pesanan->refresh();
        $arabika->refresh();
        $this->assertSame(Pesanan::STATUS_DIBAYAR, $pesanan->status);
        $this->assertSame('settlement', $pesanan->midtrans_status);
        $this->assertLessThan($initialFisik, $arabika->stok_fisik);
    }

    public function test_webhook_rejects_invalid_signature_and_accepts_valid_settlement(): void
    {
        $pesanan = Pesanan::query()->where('status', Pesanan::STATUS_MENUNGGU_BAYAR)->firstOrFail();
        $gross = number_format($pesanan->total_harga, 2, '.', '');

        $this->postJson('/midtrans/notification', [
            'order_id' => $pesanan->kode_pesanan,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertStatus(403);

        $validSig = hash('sha512', $pesanan->kode_pesanan.'200'.$gross.'SB-Mid-server-TESTKEY');

        $this->postJson('/midtrans/notification', [
            'order_id' => $pesanan->kode_pesanan,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_id' => 'trx-webhook-01',
            'transaction_status' => 'settlement',
            'signature_key' => $validSig,
        ])->assertStatus(200);

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_DIBAYAR, $pesanan->status);
        $this->assertSame('settlement', $pesanan->midtrans_status);
        $this->assertSame('trx-webhook-01', $pesanan->midtrans_transaction_id);
    }
}
