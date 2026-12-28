@extends('layouts.admin')

@section('title', 'Dasbor Stok — Admin Hidji')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#3F2616]">Dasbor Manajemen Stok</h1>
            <p class="mt-1 text-sm text-[#85766A]">Ringkasan status stok bahan baku, prioritas restock, dan mutasi terbaru Gerai Hidji.</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route('admin.stok.index') }}" class="rounded-full bg-[#2E4A34] px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#243B29]">
                Kelola Stok &amp; Bahan &rarr;
            </a>
        </div>
    </div>

    {{-- 4 Stock KPI Cards --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-3xl border border-[#E8DECC] bg-white p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#85766A]">Total Bahan Baku</span>
            <p class="mt-2 text-3xl font-bold text-[#3F2616]">{{ $totalBahan }}</p>
            <p class="mt-1 text-xs text-[#85766A]">Terdaftar di master bahan</p>
        </div>
        <div class="rounded-3xl border border-[#B4C9A8] bg-[#E3EBDA] p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#2E4A34]">Stok Aman</span>
            <p class="mt-2 text-3xl font-bold text-[#2E4A34]">{{ $stokAmanCount }}</p>
            <p class="mt-1 text-xs text-[#2E4A34]">Di atas batas minimum</p>
        </div>
        <div class="rounded-3xl border border-[#FBE0D6] bg-[#FBE0D6]/80 p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#9A3A27]">Perlu Restock</span>
            <p class="mt-2 text-3xl font-bold text-[#9A3A27]">{{ $perluRestockCount }}</p>
            <p class="mt-1 text-xs text-[#9A3A27]">{{ $stokHabisCount }} habis &bull; {{ $stokMenipisCount }} menipis</p>
        </div>
        <div class="rounded-3xl border border-[#E8DECC] bg-white p-5 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#85766A]">Mutasi Hari Ini</span>
            <p class="mt-2 text-3xl font-bold text-[#6F4528]">{{ $mutasiHariIni }}</p>
            <p class="mt-1 text-xs text-[#85766A]">Stok masuk &amp; keluar</p>
        </div>
    </div>

    @if ($menuTanpaResep > 0)
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#FAEDCD] bg-[#FAEDCD]/80 px-5 py-3.5 text-sm text-[#916000]">
            <span>Ada <strong>{{ $menuTanpaResep }} menu aktif</strong> yang belum memiliki resep bahan baku.</span>
            <a href="{{ route('admin.menu.index') }}" class="font-bold underline">Lengkapi Resep &rarr;</a>
        </div>
    @endif

    {{-- Komposisi Status Stok & Prioritas Restock --}}
    <div class="mt-8 grid gap-6 lg:grid-cols-12">
        {{-- Left: Komposisi Status Stok + Kategori --}}
        <div class="space-y-6 lg:col-span-5">
            <div class="rounded-3xl border border-[#E8DECC] bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-[#3F2616]">Komposisi Status Stok</h2>
                <p class="text-xs text-[#85766A]">
                    {{ $perluRestockCount }} dari {{ $totalBahan }} bahan perlu perhatian &middot; klik untuk memfilter
                </p>

                @php
                    $amanPct = $totalBahan > 0 ? round(($stokAmanCount / $totalBahan) * 100) : 0;
                    $menipisPct = $totalBahan > 0 ? round(($stokMenipisCount / $totalBahan) * 100) : 0;
                    $habisPct = $totalBahan > 0 ? max(0, 100 - $amanPct - $menipisPct) : 0;
                @endphp

                <div class="mt-5 flex h-4 w-full overflow-hidden rounded-full bg-[#F8F2E7]">
                    @if ($amanPct > 0)
                        <div class="bg-[#2E4A34]" style="width: {{ $amanPct }}%" title="Aman: {{ $stokAmanCount }}"></div>
                    @endif
                    @if ($menipisPct > 0)
                        <div class="bg-[#D99B26]" style="width: {{ $menipisPct }}%" title="Menipis: {{ $stokMenipisCount }}"></div>
                    @endif
                    @if ($habisPct > 0)
                        <div class="bg-[#9A3A27]" style="width: {{ $habisPct }}%" title="Habis: {{ $stokHabisCount }}"></div>
                    @endif
                </div>

                <div class="mt-5 grid grid-cols-3 gap-2.5">
                    <a href="{{ route('admin.stok.index', ['status' => 'aman']) }}"
                        class="rounded-2xl border border-[#B4C9A8] bg-[#E3EBDA]/70 p-3 text-center transition hover:bg-[#E3EBDA]">
                        <span class="block text-xs font-semibold text-[#2E4A34]">Aman</span>
                        <span class="mt-1 block text-xl font-bold text-[#2E4A34]">{{ $stokAmanCount }}</span>
                    </a>
                    <a href="{{ route('admin.stok.index', ['status' => 'menipis']) }}"
                        class="rounded-2xl border border-[#FAEDCD] bg-[#FAEDCD]/80 p-3 text-center transition hover:bg-[#FAEDCD]">
                        <span class="block text-xs font-semibold text-[#916000]">Menipis</span>
                        <span class="mt-1 block text-xl font-bold text-[#916000]">{{ $stokMenipisCount }}</span>
                    </a>
                    <a href="{{ route('admin.stok.index', ['status' => 'habis']) }}"
                        class="rounded-2xl border border-[#FBE0D6] bg-[#FBE0D6]/80 p-3 text-center transition hover:bg-[#FBE0D6]">
                        <span class="block text-xs font-semibold text-[#9A3A27]">Habis</span>
                        <span class="mt-1 block text-xl font-bold text-[#9A3A27]">{{ $stokHabisCount }}</span>
                    </a>
                </div>
            </div>

            <div class="rounded-3xl border border-[#E8DECC] bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-[#3F2616]">Stok per Kategori</h2>
                <p class="text-xs text-[#85766A]">Sebaran bahan baku berdasarkan kategori</p>

                <div class="mt-4 space-y-3">
                    @forelse ($stockByCategory as $cat)
                        <a href="{{ route('admin.stok.index', ['kategori' => $cat['kategori']]) }}"
                            class="flex items-center justify-between rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/40 px-4 py-2.5 text-sm transition hover:border-[#6F4528]">
                            <span class="font-semibold text-[#3F2616]">{{ $cat['kategori'] }}</span>
                            <div class="flex items-center gap-2 text-xs">
                                <span class="rounded-full bg-white px-2.5 py-0.5 font-semibold text-[#3F2616]">{{ $cat['total'] }} bahan</span>
                                @if ($cat['perhatian'] > 0)
                                    <span class="rounded-full bg-[#FBE0D6] px-2.5 py-0.5 font-bold text-[#9A3A27]">{{ $cat['perhatian'] }} kritis</span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <p class="py-4 text-center text-sm text-[#85766A]">Belum ada kategori bahan.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right: Prioritas Restock --}}
        <div class="rounded-3xl border border-[#E8DECC] bg-white p-6 shadow-sm lg:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold text-[#3F2616]">Prioritas Restock</h2>
                    <p class="text-xs text-[#85766A]">Bahan habis atau menipis yang perlu segera dipesan</p>
                </div>
                <a href="{{ route('admin.stok.index', ['status' => 'menipis']) }}" class="text-xs font-bold text-[#6F4528] hover:underline">
                    Lihat Stok &amp; Bahan &rarr;
                </a>
            </div>

            <div class="mt-5 space-y-3">
                @forelse ($priorityRestocks as $item)
                    @php $b = $item['bahan']; @endphp
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border {{ $b->status_stok === 'habis' ? 'border-[#FBE0D6] bg-[#FBE0D6]/35' : 'border-[#FAEDCD] bg-[#FAEDCD]/40' }} p-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-[#3F2616]">{{ $b->nama }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $b->status_stok === 'habis' ? 'bg-[#9A3A27] text-white' : 'bg-[#FAEDCD] text-[#916000]' }}">
                                    {{ $b->status_stok === 'habis' ? 'Habis' : 'Menipis' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-[#85766A]">
                                Tersedia: <strong class="text-[#3F2616]">{{ number_format($b->stok_tersedia, 0, ',', '.') }} {{ $b->satuan }}</strong>
                                &bull; Min: {{ number_format($b->stok_minimum, 0, ',', '.') }} {{ $b->satuan }}
                                &bull; Rekomendasi: <strong class="text-[#2E4A34]">+{{ number_format($item['rekomendasi'], 0, ',', '.') }} {{ $b->satuan }}</strong>
                            </p>
                        </div>
                        <a href="{{ route('admin.stok.index', ['detail' => $b->id]) }}"
                            class="rounded-full bg-[#3F2616] px-4 py-2 text-xs font-semibold text-white hover:bg-[#6F4528]">
                            Detail
                        </a>
                    </div>
                @empty
                    <div class="rounded-2xl border border-[#B4C9A8] bg-[#E3EBDA]/50 p-8 text-center">
                        <p class="text-sm font-semibold text-[#2E4A34]">Semua stok bahan baku dalam kondisi aman.</p>
                        <p class="mt-1 text-xs text-[#2E4A34]/80">Tidak ada bahan yang berada di bawah batas minimum saat ini.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent Stock Mutations --}}
    <div class="mt-8 overflow-hidden rounded-3xl border border-[#E8DECC] bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-[#E8DECC] px-6 py-4">
            <div>
                <h2 class="text-lg font-bold text-[#3F2616]">Riwayat Mutasi Terbaru</h2>
                <p class="text-xs text-[#85766A]">Catatan stok masuk dan pemakaian pesanan terakhir</p>
            </div>
            <a href="{{ route('admin.mutasi.index') }}" class="text-xs font-bold text-[#6F4528] hover:underline">Lihat semua &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#E8DECC] bg-[#F8F2E7] text-xs font-semibold uppercase text-[#85766A]">
                    <tr>
                        <th class="px-6 py-3">Waktu</th>
                        <th class="px-4 py-3">Bahan</th>
                        <th class="px-4 py-3 text-center">Jenis</th>
                        <th class="px-4 py-3 text-right">Perubahan</th>
                        <th class="px-4 py-3 text-right">Stok Setelah</th>
                        <th class="px-6 py-3">Alasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E8DECC]">
                    @forelse ($recentMutations as $row)
                        <tr class="hover:bg-[#F8F2E7]/40">
                            <td class="px-6 py-3 text-xs text-[#85766A]">{{ $row->created_at->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 font-semibold text-[#3F2616]">{{ $row->bahan?->nama ?? '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                @if ($row->jenis === 'masuk')
                                    <span class="rounded-full bg-[#E3EBDA] px-2.5 py-0.5 text-xs font-bold text-[#2E4A34]">Masuk</span>
                                @else
                                    <span class="rounded-full bg-[#FBE0D6] px-2.5 py-0.5 text-xs font-bold text-[#9A3A27]">Keluar</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums">
                                @if ($row->jenis === 'masuk')
                                    <span class="text-[#2E4A34]">+{{ number_format($row->jumlah, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-[#9A3A27]">-{{ number_format($row->jumlah, 0, ',', '.') }}</span>
                                @endif
                                {{ $row->bahan?->satuan }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums text-[#3F2616]">
                                {{ number_format($row->stok_sesudah, 0, ',', '.') }} {{ $row->bahan?->satuan }}
                            </td>
                            <td class="px-6 py-3 text-xs text-[#85766A]">{{ $row->alasan }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-[#85766A]">Belum ada mutasi stok tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
