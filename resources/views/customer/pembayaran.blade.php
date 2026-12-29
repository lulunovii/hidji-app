@extends('layouts.customer')

@section('title', 'Pembayaran QRIS — ' . $pesanan->kode_pesanan)

@section('content')
    @php
        $secondsRemaining = $pesanan->expired_at ? max(0, (int) now()->diffInSeconds($pesanan->expired_at, false)) : 900;
        $statusJsonUrl = route('pembayaran.statusJson', $pesanan->kode_pesanan);
        $shouldPoll = $pesanan->status === 'menunggu_bayar' && $pesanan->midtrans_qr_url;
    @endphp

    <div class="mx-auto max-w-[1440px] px-6 py-10 lg:px-20">
        <x-order-stepper :active="3" />
        <x-flash-toast />

        <div class="mx-auto max-w-3xl rounded-[28px] border border-[#E8DECC] bg-white p-6 shadow-sm lg:p-10"
            x-data="{
                seconds: {{ $secondsRemaining }},
                pollTimer: null,
                init() {
                    setInterval(() => {
                        if (this.seconds > 0) this.seconds--;
                    }, 1000);
                    @if ($shouldPoll)
                        this.pollTimer = setInterval(() => this.checkStatus(), 5000);
                    @endif
                },
                async checkStatus() {
                    try {
                        const res = await fetch(@js($statusJsonUrl), { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (data.redirect_url) {
                            clearInterval(this.pollTimer);
                            window.location.href = data.redirect_url;
                        } else if (data.status === 'dibatalkan') {
                            clearInterval(this.pollTimer);
                            window.location.reload();
                        }
                    } catch (e) {}
                },
                formatted() {
                    const m = Math.floor(this.seconds / 60).toString().padStart(2, '0');
                    const s = (this.seconds % 60).toString().padStart(2, '0');
                    return m + ':' + s;
                }
            }">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E8DECC] pb-5">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#85766A]">Kode Pesanan</span>
                    <h1 class="text-2xl font-bold text-[#3F2616]">{{ $pesanan->kode_pesanan }}</h1>
                    <p class="mt-0.5 text-xs text-[#85766A]">
                        Ambil {{ $pesanan->tanggal_ambil->translatedFormat('d M Y') }} • Slot {{ $pesanan->slot_waktu }} WIB
                    </p>
                </div>

                @if ($pesanan->status === 'dibatalkan')
                    <span class="rounded-full bg-[#FBE0D6] px-4 py-2 text-xs font-bold text-[#9A3A27]">
                        Pesanan Kedaluwarsa / Dibatalkan
                    </span>
                @else
                    <div class="rounded-2xl border border-[#FAEDCD] bg-[#FAEDCD] px-4 py-2.5 text-right">
                        <span class="block text-[11px] font-semibold text-[#916000]">Sisa Waktu Pembayaran</span>
                        <span class="text-lg font-bold tabular-nums text-[#916000]" x-text="formatted()"></span>
                    </div>
                @endif
            </div>

            @if ($pesanan->status === 'dibatalkan')
                <div class="mt-6 rounded-2xl bg-[#FBE0D6] p-6 text-center text-[#9A3A27]">
                    <p class="font-bold">Batas waktu pembayaran telah berakhir.</p>
                    <p class="mt-1 text-sm">Bahan baku yang sempat ditahan telah dilepaskan kembali ke stok tersedia.</p>
                    <a href="{{ route('menu.index') }}" class="mt-4 inline-block rounded-full bg-[#6F4528] px-6 py-2.5 text-sm font-semibold text-white">
                        Buat Pesanan Baru
                    </a>
                </div>
            @else
                @if (! empty($midtransError))
                    <div class="mt-6 rounded-2xl border border-[#FBE0D6] bg-[#FBE0D6]/80 px-5 py-3.5 text-xs text-[#9A3A27]">
                        <p class="font-bold">Gagal memuat QRIS dari Midtrans Sandbox</p>
                        <p class="mt-0.5">{{ $midtransError }}</p>
                    </div>
                @endif

                <div class="mt-8 grid gap-8 md:grid-cols-2 md:items-center">
                    {{-- Midtrans QRIS Box --}}
                    <div class="flex flex-col items-center justify-center rounded-3xl border border-[#E8DECC] bg-[#F8F2E7] p-6">
                        <span class="mb-3 rounded-full bg-white px-3 py-1 text-xs font-bold text-[#3F2616] shadow-sm">
                            QRIS {{ $pesanan->midtrans_qr_url ? 'MIDTRANS SANDBOX' : 'GERAI HIDJI UGM' }}
                        </span>
                        <div class="rounded-2xl bg-white p-4 shadow-sm">
                            @if ($pesanan->midtrans_qr_url)
                                <img src="{{ $pesanan->midtrans_qr_url }}" alt="QRIS Pembayaran {{ $pesanan->kode_pesanan }}" class="h-52 w-52 object-contain">
                            @else
                                <svg class="h-48 w-48" viewBox="0 0 100 100" fill="none">
                                    <rect width="100" height="100" fill="#FFFFFF" />
                                    <rect x="6" y="6" width="24" height="24" rx="2" stroke="#3F2616" stroke-width="4" />
                                    <rect x="13" y="13" width="10" height="10" fill="#2E4A34" />
                                    <rect x="70" y="6" width="24" height="24" rx="2" stroke="#3F2616" stroke-width="4" />
                                    <rect x="77" y="13" width="10" height="10" fill="#2E4A34" />
                                    <rect x="6" y="70" width="24" height="24" rx="2" stroke="#3F2616" stroke-width="4" />
                                    <rect x="13" y="77" width="10" height="10" fill="#2E4A34" />
                                    <rect x="38" y="8" width="6" height="6" fill="#3F2616" />
                                    <rect x="50" y="8" width="6" height="6" fill="#3F2616" />
                                    <rect x="38" y="20" width="12" height="6" fill="#3F2616" />
                                    <rect x="56" y="20" width="6" height="12" fill="#3F2616" />
                                    <rect x="8" y="38" width="6" height="12" fill="#3F2616" />
                                    <rect x="20" y="38" width="10" height="6" fill="#3F2616" />
                                    <rect x="38" y="38" width="24" height="24" rx="4" fill="#2E4A34" />
                                    <path d="M46 53 C46 47 52 45 54 43 C55 46 54 53 46 53 Z" fill="#E3EBDA" />
                                    <rect x="68" y="38" width="8" height="6" fill="#3F2616" />
                                    <rect x="82" y="38" width="12" height="6" fill="#3F2616" />
                                    <rect x="68" y="50" width="14" height="6" fill="#3F2616" />
                                    <rect x="88" y="50" width="6" height="12" fill="#3F2616" />
                                    <rect x="38" y="70" width="10" height="6" fill="#3F2616" />
                                    <rect x="54" y="70" width="6" height="14" fill="#3F2616" />
                                    <rect x="68" y="68" width="12" height="6" fill="#3F2616" />
                                    <rect x="86" y="70" width="8" height="8" fill="#3F2616" />
                                    <rect x="38" y="84" width="10" height="10" fill="#3F2616" />
                                    <rect x="68" y="82" width="14" height="12" fill="#3F2616" />
                                    <rect x="86" y="86" width="8" height="8" fill="#3F2616" />
                                </svg>
                            @endif
                        </div>
                        <p class="mt-3 text-center text-xs text-[#85766A]">
                            @if ($pesanan->midtrans_qr_url)
                                Pindai QRIS atau salin URL gambar QR ke Midtrans Simulator Sandbox.
                            @else
                                Scan QR menggunakan e-wallet atau mobile banking Anda.
                            @endif
                        </p>
                        @if ($pesanan->midtrans_qr_url)
                            <div class="mt-2 flex flex-wrap justify-center gap-2 text-[11px]">
                                <a href="{{ $pesanan->midtrans_qr_url }}" target="_blank" class="rounded-full border border-[#E8DECC] bg-white px-3 py-1 font-semibold text-[#6F4528] hover:border-[#6F4528]">
                                    Buka Gambar QR
                                </a>
                                <a href="https://simulator.sandbox.midtrans.com/qris/index" target="_blank" class="rounded-full border border-[#B4C9A8] bg-[#E3EBDA] px-3 py-1 font-semibold text-[#2E4A34] hover:bg-[#B4C9A8]/60">
                                    Simulator Midtrans
                                </a>
                            </div>
                        @endif
                    </div>

                    {{-- Amount & Verification Controls --}}
                    <div class="space-y-5">
                        <div class="rounded-2xl border border-[#B4C9A8] bg-[#E3EBDA] p-5">
                            <span class="text-xs font-semibold uppercase tracking-wider text-[#2E4A34]">Total yang Harus Dibayar</span>
                            <p class="mt-1 text-3xl font-bold text-[#3F2616]">Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</p>
                            @if ($pesanan->midtrans_status)
                                <p class="mt-1 text-xs font-medium text-[#2E4A34]">
                                    Status Midtrans: <strong class="uppercase">{{ $pesanan->midtrans_status }}</strong>
                                </p>
                            @endif
                        </div>

                        <div class="rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/60 p-4 text-xs leading-relaxed text-[#85766A]">
                            <p class="font-semibold text-[#3F2616]">Langkah Pembayaran QRIS:</p>
                            <ol class="mt-1.5 list-decimal space-y-1 pl-4">
                                <li>Pindai kode QRIS di samping menggunakan aplikasi e-wallet atau Simulator Midtrans Sandbox.</li>
                                <li>Halaman ini otomatis memeriksa status pembayaran setiap 5 detik.</li>
                                <li>Atau klik <strong>Cek Status Pembayaran</strong> setelah menyelesaikan transaksi.</li>
                            </ol>
                        </div>

                        @if ($pesanan->midtrans_qr_url)
                            <form action="{{ route('pembayaran.cekStatus', $pesanan->kode_pesanan) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full rounded-full bg-[#2E4A34] py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#243B29]">
                                    Cek Status Pembayaran
                                </button>
                            </form>
                        @else
                            <form action="{{ route('pembayaran.confirm', $pesanan->kode_pesanan) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full rounded-full bg-[#2E4A34] py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#243B29]">
                                    Konfirmasi Pembayaran
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
