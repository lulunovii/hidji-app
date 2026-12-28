@extends('layouts.admin')

@section('title', 'Master Bahan — Admin Hidji')

@section('content')
    <div x-data="{
        showCreate: false,
        showEdit: false,
        showDelete: false,
        editUrl: '',
        editNama: '',
        editKategori: 'Lainnya',
        editSatuan: 'gram',
        editMin: 0,
        editHarga: '',
        deleteUrl: '',
        deleteNama: '',
        openEdit(url, nama, kategori, satuan, min, harga) {
            this.editUrl = url;
            this.editNama = nama;
            this.editKategori = kategori;
            this.editSatuan = satuan;
            this.editMin = min;
            this.editHarga = harga ?? '';
            this.showEdit = true;
        },
        openDelete(url, nama) {
            this.deleteUrl = url;
            this.deleteNama = nama;
            this.showDelete = true;
        }
    }">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#3F2616]">Katalog Master Bahan Baku</h1>
                <p class="mt-1 text-sm text-[#85766A]">Kelola daftar bahan baku, kategori, satuan baku, batas minimum, dan harga beli.</p>
            </div>
            <button type="button" @click="showCreate = true"
                class="rounded-full bg-[#2E4A34] px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#243B29]">
                + Tambah Bahan
            </button>
        </div>

        {{-- Filters --}}
        <div class="mb-6 flex flex-col justify-between gap-4 rounded-3xl border border-[#E8DECC] bg-white p-5 shadow-sm lg:flex-row lg:items-center">
            <div class="flex flex-wrap gap-2">
                @foreach (['semua' => 'Semua', 'aman' => 'Aman', 'menipis' => 'Menipis', 'habis' => 'Habis'] as $key => $label)
                    <a href="{{ route('admin.master-bahan.index', ['status' => $key, 'kategori' => $activeKategori, 'q' => $search]) }}"
                        class="rounded-full px-4 py-2 text-xs font-semibold {{ $activeStatus === $key ? 'bg-[#3F2616] text-white' : 'border border-[#E8DECC] bg-[#F8F2E7] text-[#3F2616]' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form action="{{ route('admin.master-bahan.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="status" value="{{ $activeStatus }}">
                <select name="kategori" class="rounded-full border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2 text-xs font-medium text-[#3F2616]">
                    <option value="Semua">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" @selected($activeKategori === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama bahan..."
                    class="rounded-full border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2 text-xs text-[#3F2616] focus:border-[#6F4528] focus:outline-none">
                <button type="submit" class="rounded-full bg-[#6F4528] px-4 py-2 text-xs font-semibold text-white">Filter</button>
            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-hidden rounded-3xl border border-[#E8DECC] bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-[#E8DECC] bg-[#F8F2E7] text-xs font-semibold uppercase text-[#85766A]">
                        <tr>
                            <th class="px-6 py-4">Nama Bahan</th>
                            <th class="px-4 py-4">Kategori</th>
                            <th class="px-4 py-4">Satuan</th>
                            <th class="px-4 py-4 text-right">Batas Min.</th>
                            <th class="px-4 py-4 text-right">Stok Saat Ini</th>
                            <th class="px-4 py-4 text-right">Harga Beli</th>
                            <th class="px-4 py-4 text-center">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E8DECC]">
                        @forelse ($bahans as $bahan)
                            <tr class="hover:bg-[#F8F2E7]/40">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-[#3F2616]">{{ $bahan->nama }}</p>
                                    <p class="text-xs text-[#85766A]">Dipakai di {{ $bahan->menu_bahans_count }} menu</p>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full bg-[#F8F2E7] px-3 py-1 text-xs font-medium text-[#6F4528]">{{ $bahan->kategori }}</span>
                                </td>
                                <td class="px-4 py-4 text-xs font-semibold text-[#3F2616]">{{ $bahan->satuan }}</td>
                                <td class="px-4 py-4 text-right tabular-nums font-semibold text-[#3F2616]">
                                    {{ number_format($bahan->stok_minimum, 0, ',', '.') }} {{ $bahan->satuan }}
                                </td>
                                <td class="px-4 py-4 text-right tabular-nums text-[#85766A]">
                                    {{ number_format($bahan->stok_fisik, 0, ',', '.') }} {{ $bahan->satuan }}
                                </td>
                                <td class="px-4 py-4 text-right tabular-nums text-xs text-[#3F2616]">
                                    {{ $bahan->harga_beli !== null ? 'Rp ' . number_format($bahan->harga_beli, 0, ',', '.') : '-' }}
                                </td>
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
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                            @click="openEdit(@js(route('admin.master-bahan.update', $bahan)), @js($bahan->nama), @js($bahan->kategori), @js($bahan->satuan), {{ $bahan->stok_minimum }}, @js($bahan->harga_beli))"
                                            class="rounded-full border border-[#E8DECC] px-3.5 py-1.5 text-xs font-semibold text-[#3F2616] hover:border-[#6F4528]">
                                            Ubah
                                        </button>
                                        <button type="button"
                                            @click="openDelete(@js(route('admin.master-bahan.destroy', $bahan)), @js($bahan->nama))"
                                            class="rounded-full px-3.5 py-1.5 text-xs font-semibold text-[#9A3A27] hover:bg-[#FBE0D6]">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-10 text-center text-[#85766A]">Belum ada data bahan baku.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal Tambah Bahan --}}
        <div x-show="showCreate" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="showCreate = false" class="w-full max-w-lg rounded-3xl border border-[#E8DECC] bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold text-[#3F2616]">Tambah Bahan Baku Baru</h2>
                <p class="mt-1 text-xs text-[#85766A]">Lengkapi informasi katalog bahan baku dan stok awal.</p>

                <form action="{{ route('admin.master-bahan.store') }}" method="POST" class="mt-5 space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Nama Bahan</label>
                        <input type="text" name="nama" required placeholder="Contoh: Sirup Hazelnut"
                            class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616] focus:border-[#6F4528] focus:bg-white focus:outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Kategori</label>
                            <select name="kategori" required class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616]">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Satuan Baku</label>
                            <select name="satuan" required class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616]">
                                @foreach ($satuanOptions as $sat)
                                    <option value="{{ $sat }}">{{ $sat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Stok Awal</label>
                            <input type="number" name="stok_fisik" min="0" value="0" required
                                class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616] focus:border-[#6F4528] focus:bg-white focus:outline-none">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Batas Minimum</label>
                            <input type="number" name="stok_minimum" min="0" value="100" required
                                class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616] focus:border-[#6F4528] focus:bg-white focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Harga Beli (Rp, opsional)</label>
                        <input type="number" name="harga_beli" min="0" placeholder="Contoh: 45000"
                            class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616] focus:border-[#6F4528] focus:bg-white focus:outline-none">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showCreate = false" class="rounded-full border border-[#E8DECC] px-5 py-2 text-xs font-semibold text-[#3F2616]">Batal</button>
                        <button type="submit" class="rounded-full bg-[#2E4A34] px-5 py-2 text-xs font-semibold text-white hover:bg-[#243B29]">Simpan Bahan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Bahan --}}
        <div x-show="showEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="showEdit = false" class="w-full max-w-lg rounded-3xl border border-[#E8DECC] bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold text-[#3F2616]">Ubah Master Bahan</h2>
                <p class="mt-1 text-xs text-[#85766A]">Untuk menambah jumlah stok fisik, gunakan tombol Catat Restock di halaman Stok &amp; Bahan.</p>

                <form :action="editUrl" method="POST" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Nama Bahan</label>
                        <input type="text" name="nama" x-model="editNama" required
                            class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616] focus:border-[#6F4528] focus:bg-white focus:outline-none">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Kategori</label>
                            <select name="kategori" x-model="editKategori" required class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616]">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Satuan Baku</label>
                            <select name="satuan" x-model="editSatuan" required class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616]">
                                @foreach ($satuanOptions as $sat)
                                    <option value="{{ $sat }}">{{ $sat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Batas Minimum</label>
                            <input type="number" name="stok_minimum" x-model="editMin" min="0" required
                                class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616] focus:border-[#6F4528] focus:bg-white focus:outline-none">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#3F2616]">Harga Beli (Rp, opsional)</label>
                            <input type="number" name="harga_beli" x-model="editHarga" min="0"
                                class="w-full rounded-2xl border border-[#E8DECC] bg-[#F8F2E7]/50 px-4 py-2.5 text-sm text-[#3F2616] focus:border-[#6F4528] focus:bg-white focus:outline-none">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showEdit = false" class="rounded-full border border-[#E8DECC] px-5 py-2 text-xs font-semibold text-[#3F2616]">Batal</button>
                        <button type="submit" class="rounded-full bg-[#3F2616] px-5 py-2 text-xs font-semibold text-white hover:bg-[#6F4528]">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Hapus Bahan --}}
        <div x-show="showDelete" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="showDelete = false" class="w-full max-w-md rounded-3xl border border-[#E8DECC] bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold text-[#3F2616]">Hapus Bahan Baku?</h2>
                <p class="mt-2 text-sm text-[#85766A]">
                    Apakah Anda yakin ingin menghapus <strong class="text-[#3F2616]" x-text="deleteNama"></strong>? Bahan yang masih dipakai di resep menu atau memiliki riwayat mutasi tidak dapat dihapus.
                </p>
                <form :action="deleteUrl" method="POST" class="mt-5 flex justify-end gap-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="showDelete = false" class="rounded-full border border-[#E8DECC] px-5 py-2 text-xs font-semibold text-[#3F2616]">Batal</button>
                    <button type="submit" class="rounded-full bg-[#9A3A27] px-5 py-2 text-xs font-semibold text-white hover:bg-[#7D2E1E]">Ya, Hapus</button>
                </form>
            </div>
        </div>
    </div>
@endsection
