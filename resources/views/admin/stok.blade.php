@extends('layouts.admin')

@section('title', 'Stok & Bahan — Admin Hidji')

@section('content')
    <div x-data="{
        details: @js($detailMap),
        showDetail: false,
        showRestock: false,
        activeBahan: null,
        restockBahanId: @js($allBahans->first()?->id ?? ''),
        restockJumlah: '',
        restockAlasan: 'Pengiriman rutin supplier',
        init() {
            const initialId = @js($selectedBahanId);
            if (initialId && this.details[initialId]) {
                this.openDetail(initialId);
            }
        },
        openDetail(id) {
            this.activeBahan = this.details[id] ?? null;
            if (this.activeBahan) {
                this.restockBahanId = this.activeBahan.id;
                this.restockJumlah = this.activeBahan.rekomendasi > 0 ? this.activeBahan.rekomendasi : '';
                this.showDetail = true;
            }
        },
        openRestockFromDetail() {
            if (this.activeBahan) {
                this.restockBahanId = this.activeBahan.id;
                this.restockJumlah = this.activeBahan.rekomendasi > 0 ? this.activeBahan.rekomendasi : '';
            }
            this.showDetail = false;
            this.showRestock = true;
        },
        formatAngka(val) {
            return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(val ?? 0);
        }
    }">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#3F2616]">Stok &amp; Bahan Baku</h1>
                <p class="mt-1 text-sm text-[#85766A]">Pantau stok fisik, stok ditahan pesanan, stok tersedia, dan menu terdampak per bahan baku.</p>
            </div>
            <button type="button" @click="showRestock = true"
                class="rounded-full bg-[#2E4A34] px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#243B29]">
                + Catat Restock
            </button>
        </div>

        {{-- Summary Cards --}}
        <div class="mb-6 grid gap-4 sm:grid-cols-4">
            <div class="rounded-3xl border border-[#E8DECC] bg-white p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#85766A]">Total Bahan</span>
                <p class="mt-1 text-3xl font-bold text-[#3F2616]">{{ $counts['semua'] }}</p>
            </div>
            <div class="rounded-3xl border border-[#B4C9A8] bg-[#E3EBDA] p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#2E4A34]">Stok Aman</span>
                <p class="mt-1 text-3xl font-bold text-[#2E4A34]">{{ $counts['aman'] }}</p>
            </div>
            <div class="rounded-3xl border border-[#FAEDCD] bg-[#FAEDCD] p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#916000]">Stok Menipis</span>
                <p class="mt-1 text-3xl font-bold text-[#916000]">{{ $counts['menipis'] }}</p>
            </div>
            <div class="rounded-3xl border border-[#FBE0D6] bg-[#FBE0D6] p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#9A3A27]">Stok Habis</span>
                <p class="mt-1 text-3xl font-bold text-[#9A3A27]">{{ $counts['habis'] }}</p>
            </div>
        </div>

        {{-- Filters & Search --}}
        <div class="mb-6 flex flex-col justify-between gap-4 rounded-3xl border border-[#E8DECC] bg-white p-5 shadow-sm lg:flex-row lg:items-center">
            <div class="flex flex-wrap gap-2">
                @foreach (['semua' => 'Semua', 'aman' => 'Aman', 'menipis' => 'Menipis', 'habis' => 'Habis'] as $key => $label)
                    <a href="{{ route('admin.stok.index', ['status' => $key, 'kategori' => $kategori, 'q' => $search]) }}"
                        class="rounded-full px-4 py-2 text-xs font-semibold transition {{ $status === $key ? 'bg-[#3F2616] text-white' : 'border border-[#E8DECC] bg-[#F8F2E7] text-[#3F2616]' }}">
                        {{ $label }} ({{ $counts[$key] }})
                    </a>
                @endforeach
            </div>

            <form action="{{ route('admin.stok.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <select name="kategori" class="rounded-full border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2 text-xs font-medium text-[#3F2616]">
                    <option value="Semua">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" @selected($kategori === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama bahan..."
                    class="rounded-full border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2 text-xs text-[#3F2616] focus:border-[#6F4528] focus:outline-none">
                <button type="submit" class="rounded-full bg-[#6F4528] px-4 py-2 text-xs font-semibold text-white">Filter</button>
            </form>
        </div>

        {{-- Stock Table --}}
        <div class="overflow-hidden rounded-3xl border border-[#E8DECC] bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-[#E8DECC] bg-[#F8F2E7] text-xs font-semibold uppercase tracking-wider text-[#85766A]">
                        <tr>
                            <th class="px-6 py-4">Nama Bahan</th>
                            <th class="px-4 py-4">Kategori</th>
                            <th class="px-4 py-4 text-right">Stok Fisik</th>
                            <th class="px-4 py-4 text-right">Ditahan</th>
                            <th class="px-4 py-4 text-right">Tersedia</th>
                            <th class="px-4 py-4 text-right">Batas Min.</th>
                            <th class="px-4 py-4 text-center">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E8DECC]">
                        @forelse ($bahans as $bahan)
                            <tr class="hover:bg-[#F8F2E7]/40">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-[#3F2616]">{{ $bahan->nama }}</p>
                                    <p class="text-xs text-[#85766A]">{{ $bahan->menus->count() }} menu terkait</p>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full bg-[#F8F2E7] px-3 py-1 text-xs font-medium text-[#6F4528]">{{ $bahan->kategori }}</span>
                                </td>
                                <td class="px-4 py-4 text-right tabular-nums">{{ number_format($bahan->stok_fisik, fmod($bahan->stok_fisik, 1) != 0 ? 2 : 0, ',', '.') }} {{ $bahan->satuan }}</td>
                                <td class="px-4 py-4 text-right tabular-nums text-[#85766A]">{{ number_format($bahan->stok_ditahan, fmod($bahan->stok_ditahan, 1) != 0 ? 2 : 0, ',', '.') }} {{ $bahan->satuan }}</td>
                                <td class="px-4 py-4 text-right font-bold tabular-nums text-[#3F2616]">{{ number_format($bahan->stok_tersedia, fmod($bahan->stok_tersedia, 1) != 0 ? 2 : 0, ',', '.') }} {{ $bahan->satuan }}</td>
                                <td class="px-4 py-4 text-right tabular-nums text-[#85766A]">{{ number_format($bahan->stok_minimum, fmod($bahan->stok_minimum, 1) != 0 ? 2 : 0, ',', '.') }} {{ $bahan->satuan }}</td>
                                <td class="px-4 py-4 text-center">
                                    @if ($bahan->status_stok === 'aman')
                                        <span class="rounded-full bg-[#E3EBDA] px-3 py-1 text-xs font-bold text-[#2E4A34]">Aman</span>
                                    @elseif ($bahan->status_stok === 'menipis')
                                        <span class="rounded-full bg-[#FAEDCD] px-3 py-1 text-xs font-bold text-[#916000]">Menipis</span>
                                    @else
                                        <span class="rounded-full bg-[#FBE0D6] px-3 py-1 text-xs font-bold text-[#9A3A27]">Habis</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button type="button" @click="openDetail({{ $bahan->id }})"
                                        class="rounded-full border border-[#E8DECC] bg-white px-4 py-1.5 text-xs font-semibold text-[#3F2616] transition hover:border-[#6F4528] hover:bg-[#F8F2E7]">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-10 text-center text-[#85766A]">Tidak ada bahan baku yang sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal Detail Bahan & Menu Terdampak --}}
        <div x-show="showDetail" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="showDetail = false">
            <div @click.away="showDetail = false" class="max-h-[88vh] w-full max-w-2xl overflow-y-auto rounded-3xl border border-[#E8DECC] bg-white p-6 shadow-xl">
                <template x-if="activeBahan">
                    <div>
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-xl font-bold text-[#3F2616]" x-text="activeBahan.nama"></h2>
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                        :class="{
                                            'bg-[#E3EBDA] text-[#2E4A34]': activeBahan.status_stok === 'aman',
                                            'bg-[#FAEDCD] text-[#916000]': activeBahan.status_stok === 'menipis',
                                            'bg-[#FBE0D6] text-[#9A3A27]': activeBahan.status_stok === 'habis',
                                        }"
                                        x-text="activeBahan.status_stok === 'aman' ? 'Aman' : (activeBahan.status_stok === 'menipis' ? 'Menipis' : 'Habis')"></span>
                                </div>
                                <p class="mt-1 text-xs text-[#85766A]">
                                    Kategori: <strong class="text-[#3F2616]" x-text="activeBahan.kategori"></strong>
                                    &middot; Satuan: <strong class="text-[#3F2616]" x-text="activeBahan.satuan"></strong>
                                </p>
                            </div>
                            <button type="button" @click="showDetail = false" class="rounded-full p-1 text-xl leading-none text-[#85766A] hover:bg-[#F8F2E7]">&times;</button>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 p-3">
                                <span class="text-[11px] text-[#85766A]">Stok Fisik</span>
                                <p class="mt-0.5 text-sm font-bold text-[#3F2616]" x-text="formatAngka(activeBahan.stok_fisik) + ' ' + activeBahan.satuan"></p>
                            </div>
                            <div class="rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 p-3">
                                <span class="text-[11px] text-[#85766A]">Ditahan</span>
                                <p class="mt-0.5 text-sm font-bold text-[#85766A]" x-text="formatAngka(activeBahan.stok_ditahan) + ' ' + activeBahan.satuan"></p>
                            </div>
                            <div class="rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 p-3">
                                <span class="text-[11px] text-[#85766A]">Tersedia</span>
                                <p class="mt-0.5 text-sm font-bold text-[#2E4A34]" x-text="formatAngka(activeBahan.stok_tersedia) + ' ' + activeBahan.satuan"></p>
                            </div>
                            <div class="rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 p-3">
                                <span class="text-[11px] text-[#85766A]">Batas Minimum</span>
                                <p class="mt-0.5 text-sm font-bold text-[#3F2616]" x-text="formatAngka(activeBahan.stok_minimum) + ' ' + activeBahan.satuan"></p>
                            </div>
                        </div>

                        <div class="mt-6">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-bold text-[#3F2616]">Menu yang Terdampak</h3>
                                <span class="rounded-full bg-[#F8F2E7] px-2.5 py-0.5 text-xs font-semibold text-[#6F4528]" x-text="activeBahan.menus.length + ' menu'"></span>
                            </div>
                            <p class="mt-0.5 text-xs text-[#85766A]">Daftar menu yang menggunakan bahan baku ini dalam resepnya.</p>

                            <template x-if="activeBahan.menus.length > 0">
                                <div class="mt-3 max-h-64 overflow-y-auto rounded-2xl border border-[#E8DECC]">
                                    <table class="w-full text-left text-xs">
                                        <thead class="sticky top-0 bg-[#F8F2E7] font-semibold uppercase text-[#85766A]">
                                            <tr>
                                                <th class="px-4 py-2.5">Nama Menu</th>
                                                <th class="px-3 py-2.5">Kategori</th>
                                                <th class="px-3 py-2.5 text-right">Takaran</th>
                                                <th class="px-4 py-2.5 text-center">Est. Porsi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#E8DECC]">
                                            <template x-for="menu in activeBahan.menus" :key="menu.id">
                                                <tr class="hover:bg-[#F8F2E7]/40">
                                                    <td class="px-4 py-2.5 font-semibold text-[#3F2616]" x-text="menu.nama"></td>
                                                    <td class="px-3 py-2.5 text-[#85766A]" x-text="menu.kategori"></td>
                                                    <td class="px-3 py-2.5 text-right tabular-nums" x-text="formatAngka(menu.takaran) + ' ' + activeBahan.satuan"></td>
                                                    <td class="px-4 py-2.5 text-center">
                                                        <span class="rounded-full px-2.5 py-0.5 font-bold"
                                                            :class="menu.estimasi_porsi > 0 ? 'bg-[#E3EBDA] text-[#2E4A34]' : 'bg-[#FBE0D6] text-[#9A3A27]'"
                                                            x-text="menu.estimasi_porsi > 0 ? menu.estimasi_porsi + ' porsi' : 'Habis'"></span>
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </template>

                            <template x-if="activeBahan.menus.length === 0">
                                <div class="mt-3 rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/40 p-5 text-center text-xs text-[#85766A]">
                                    Belum ada menu yang menggunakan bahan baku ini.
                                </div>
                            </template>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center justify-end gap-2.5 border-t border-[#E8DECC] pt-4">
                            <button type="button" @click="showDetail = false"
                                class="rounded-full border border-[#E8DECC] px-5 py-2 text-xs font-semibold text-[#3F2616]">
                                Tutup
                            </button>
                            <button type="button" @click="openRestockFromDetail()"
                                class="rounded-full bg-[#2E4A34] px-5 py-2 text-xs font-semibold text-white hover:bg-[#243B29]">
                                + Restock Bahan Ini
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Modal Catat Restock --}}
        <div x-show="showRestock" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="showRestock = false">
            <div @click.away="showRestock = false" class="w-full max-w-lg rounded-3xl border border-[#E8DECC] bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-[#3F2616]">Catat Restock Bahan</h2>
                        <p class="mt-1 text-xs text-[#85766A]">Tambahkan stok fisik masuk dan catat otomatis ke riwayat mutasi.</p>
                    </div>
                    <button type="button" @click="showRestock = false" class="rounded-full p-1 text-xl leading-none text-[#85766A] hover:bg-[#F8F2E7]">&times;</button>
                </div>

                <form action="{{ route('admin.restock.store') }}" method="POST" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Pilih Bahan Baku</label>
                        <select name="bahan_id" x-model="restockBahanId" required
                            class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616]">
                            @foreach ($allBahans as $b)
                                <option value="{{ $b->id }}">{{ $b->nama }} (Tersedia: {{ number_format($b->stok_tersedia, fmod($b->stok_tersedia, 1) != 0 ? 2 : 0, ',', '.') }} {{ $b->satuan }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Jumlah Stok Masuk</label>
                        <input type="number" name="jumlah" x-model="restockJumlah" min="0.01" step="any" required placeholder="Contoh: 500"
                            class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616] focus:border-[#6F4528] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Keterangan / Alasan</label>
                        <input type="text" name="alasan" x-model="restockAlasan" required placeholder="Contoh: Pengiriman supplier pagi"
                            class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616] focus:border-[#6F4528] focus:bg-white focus:outline-none">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showRestock = false" class="rounded-full border border-[#E8DECC] px-5 py-2 text-xs font-semibold text-[#3F2616]">Batal</button>
                        <button type="submit" class="rounded-full bg-[#2E4A34] px-5 py-2 text-xs font-semibold text-white hover:bg-[#243B29]">Simpan Restock</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
