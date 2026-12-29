@extends('layouts.customer')

@section('title', 'Pembayaran — ' . $pesanan->kode_pesanan)

@section('content')
    @php
        $secondsRemaining = $pesanan->expired_at ? max(0, (int) now()->diffInSeconds($pesanan->expired_at, false)) : 900;
    @endphp

    <div class="mx-auto max-w-[1440px] px-6 py-10 lg:px-20">
        <x-order-stepper :active="3" />
        <x-flash-toast />

        <div class="mx-auto max-w-3xl rounded-[28px] border border-[#E8DECC] bg-white p-6 shadow-sm lg:p-10"
            x-data="{
                seconds: {{ $secondsRemaining }},
                init() {
                    setInterval(() => { if (this.seconds > 0) this.seconds--; }, 1000);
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
                    <div class="rounded-2xl bg-[#FAEDCD] px-4 py-2.5 text-right">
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
                <div class="mx-auto mt-8 max-w-md space-y-5">
                    <div class="rounded-2xl border border-[#B4C9A8] bg-[#E3EBDA] p-5 text-center">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#2E4A34]">Total yang Harus Dibayar</span>
                        <p class="mt-1 text-3xl font-bold text-[#3F2616]">Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</p>
                    </div>

                    <button type="button" id="pay-button" class="w-full rounded-full bg-[#2E4A34] py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#243B29]">
                        Bayar Sekarang
                    </button>
                </div>

                <script src="https://app.sandbox.midtrans.com/snap/snap.js"
                        data-client-key="{{ config('midtrans.client_key') }}"></script>
                <script>
                    document.getElementById('pay-button').onclick = () => {
                        window.snap.pay(@js($token), {
                            onSuccess: () => location.href = @js(route('pesanan.status', $pesanan->kode_pesanan)),
                            onPending: () => alert('Menunggu pembayaran'),
                            onError: () => alert('Pembayaran gagal'),
                        });
                    };
                </script>
            @endif
        </div>
    </div>
@endsection