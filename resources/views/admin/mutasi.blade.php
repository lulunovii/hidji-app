@extends('layouts.admin')

@section('title', 'Riwayat Mutasi Stok — Admin Hidji')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#3F2616]">Riwayat Mutasi Stok</h1>
            <p class="mt-1 text-sm text-[#85766A]">Catatan lengkap stok masuk (restock) dan pemakaian pesanan.</p>
        </div>
        <a href="{{ route('admin.laporan.csv', ['tab' => 'riwayat_stok', 'start_date' => $startDate, 'end_date' => $endDate]) }}"
            class="rounded-full border border-[#B4C9A8] bg-[#E3EBDA] px-5 py-2.5 text-sm font-semibold text-[#2E4A34] hover:bg-[#B4C9A8]/60">
            Ekspor CSV Mutasi
        </a>
    </div>

    {{-- Summary Cards --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="rounded-3xl border border-[#B4C9A8] bg-[#E3EBDA] p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#2E4A34]">Stok Masuk</span>
            <p class="mt-1 text-3xl font-bold text-[#2E4A34]">{{ $summary['masuk'] }}</p>
            <p class="mt-1 text-xs text-[#2E4A34]/80">Transaksi restock &amp; awal</p>
        </div>
        <div class="rounded-3xl border border-[#FBE0D6] bg-[#FBE0D6] p-5">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#9A3A27]">Stok Keluar</span>
            <p class="mt-1 text-3xl font-bold text-[#9A3A27]">{{ $summary['keluar'] }}</p>
            <p class="mt-1 text-xs text-[#9A3A27]/80">Pemakaian pesanan</p>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="mb-6 flex flex-col justify-between gap-4 rounded-3xl border border-[#E8DECC] bg-white p-5 shadow-sm lg:flex-row lg:items-center">
        <div class="flex flex-wrap gap-2">
            @foreach (['semua' => 'Semua', 'masuk' => 'Masuk', 'keluar' => 'Keluar'] as $key => $label)
                <a href="{{ route('admin.mutasi.index', ['jenis' => $key, 'bahan_id' => $bahanId, 'start_date' => $startDate, 'end_date' => $endDate, 'q' => $search]) }}"
                    class="rounded-full px-4 py-2 text-xs font-semibold {{ $jenis === $key ? 'bg-[#3F2616] text-white' : 'border border-[#E8DECC] bg-[#F8F2E7] text-[#3F2616]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form action="{{ route('admin.mutasi.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            <select name="bahan_id" class="rounded-full border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2 text-xs font-medium text-[#3F2616]">
                <option value="0">Semua Bahan</option>
                @foreach ($bahans as $b)
                    <option value="{{ $b->id }}" @selected($bahanId === $b->id)>{{ $b->nama }}</option>
                @endforeach
            </select>
            <input type="date" name="start_date" value="{{ $startDate }}" class="rounded-full border border-[#E8DECC] bg-[#F8F2E7]/50 px-3 py-2 text-xs text-[#3F2616]">
            <span class="text-xs text-[#85766A]">s/d</span>
            <input type="date" name="end_date" value="{{ $endDate }}" class="rounded-full border border-[#E8DECC] bg-[#F8F2E7]/50 px-3 py-2 text-xs text-[#3F2616]">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari alasan / bahan..."
                class="rounded-full border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2 text-xs text-[#3F2616] focus:border-[#6F4528] focus:outline-none">
            <button type="submit" class="rounded-full bg-[#6F4528] px-4 py-2 text-xs font-semibold text-white">Terapkan</button>
        </form>
    </div>

    {{-- Table --}}
    <div class="overflow-hidden rounded-3xl border border-[#E8DECC] bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#E8DECC] bg-[#F8F2E7] text-xs font-semibold uppercase text-[#85766A]">
                    <tr>
                        <th class="px-6 py-4">Waktu</th>
                        <th class="px-4 py-4">Bahan</th>
                        <th class="px-4 py-4 text-center">Jenis</th>
                        <th class="px-4 py-4 text-right">Perubahan</th>
                        <th class="px-4 py-4 text-right">Sebelum &rarr; Sesudah</th>
                        <th class="px-4 py-4">Alasan</th>
                        <th class="px-6 py-4">Dicatat oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E8DECC]">
                    @forelse ($mutasis as $row)
                        <tr class="hover:bg-[#F8F2E7]/40">
                            <td class="px-6 py-3.5 text-xs text-[#85766A]">{{ $row->created_at->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3.5 font-semibold text-[#3F2616]">{{ $row->bahan?->nama ?? '-' }}</td>
                            <td class="px-4 py-3.5 text-center">
                                @if ($row->jenis === 'masuk')
                                    <span class="rounded-full bg-[#E3EBDA] px-3 py-0.5 text-xs font-bold text-[#2E4A34]">Masuk</span>
                                @else
                                    <span class="rounded-full bg-[#FBE0D6] px-3 py-0.5 text-xs font-bold text-[#9A3A27]">Keluar</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right font-bold tabular-nums">
                                @if ($row->jenis === 'masuk')
                                    <span class="text-[#2E4A34]">+{{ number_format($row->jumlah, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-[#9A3A27]">-{{ number_format($row->jumlah, 0, ',', '.') }}</span>
                                @endif
                                {{ $row->bahan?->satuan }}
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-xs">
                                {{ number_format($row->stok_sebelum, 0, ',', '.') }} &rarr; <strong>{{ number_format($row->stok_sesudah, 0, ',', '.') }}</strong> {{ $row->bahan?->satuan }}
                            </td>
                            <td class="px-4 py-3.5 text-xs text-[#3F2616]">{{ $row->alasan }}</td>
                            <td class="px-6 py-3.5 text-xs text-[#85766A]">{{ $row->user?->name ?? 'Sistem' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-[#85766A]">Belum ada riwayat mutasi stok pada rentang ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($mutasis->hasPages())
            <div class="border-t border-[#E8DECC] px-6 py-4">
                {{ $mutasis->links() }}
            </div>
        @endif
    </div>
@endsection
