<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\RiwayatStok;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class StockManagementController extends Controller
{
    public const KATEGORI_OPTIONS = [
        'Kebutuhan Bar',
        'Bahan Kopi',
        'Bahan Matcha',
        'Tambahan',
        'Lainnya',
    ];

    public const SATUAN_OPTIONS = [
        'gram',
        'ml',
        'pcs',
        'liter',
        'botol',
        'kg',
    ];

    public function stok(Request $request, StockService $stockService): View
    {
        $stockService->releaseExpiredOrders();

        $status = $request->string('status')->toString() ?: 'semua';
        $kategori = $request->string('kategori')->toString() ?: 'Semua';
        $search = trim($request->string('q')->toString());
        $selectedBahanId = $request->integer('detail');

        $allBahans = Bahan::query()
            ->with(['menus.menuBahans.bahan'])
            ->orderBy('nama')
            ->get();

        $counts = [
            'semua' => $allBahans->count(),
            'aman' => $allBahans->filter(fn (Bahan $b) => $b->status_stok === 'aman')->count(),
            'menipis' => $allBahans->filter(fn (Bahan $b) => $b->status_stok === 'menipis')->count(),
            'habis' => $allBahans->filter(fn (Bahan $b) => $b->status_stok === 'habis')->count(),
        ];

        $categories = $allBahans->pluck('kategori')->filter()->unique()->sort()->values();

        $bahans = $allBahans
            ->when(in_array($status, ['aman', 'menipis', 'habis'], true), fn ($c) => $c->filter(fn (Bahan $b) => $b->status_stok === $status))
            ->when($kategori !== 'Semua', fn ($c) => $c->where('kategori', $kategori))
            ->when($search !== '', fn ($c) => $c->filter(fn (Bahan $b) => str_contains(mb_strtolower($b->nama), mb_strtolower($search))))
            ->values();

        $detailMap = $allBahans->mapWithKeys(function (Bahan $bahan): array {
            $targetStok = max($bahan->stok_minimum * 2, $bahan->stok_minimum + 1);
            $rekomendasi = in_array($bahan->status_stok, ['menipis', 'habis'], true)
                ? max(1, round($targetStok - $bahan->stok_tersedia, 2))
                : 0;

            return [
                $bahan->id => [
                    'id' => $bahan->id,
                    'nama' => $bahan->nama,
                    'kategori' => $bahan->kategori,
                    'satuan' => $bahan->satuan,
                    'stok_fisik' => $bahan->stok_fisik,
                    'stok_ditahan' => $bahan->stok_ditahan,
                    'stok_tersedia' => $bahan->stok_tersedia,
                    'stok_minimum' => $bahan->stok_minimum,
                    'status_stok' => $bahan->status_stok,
                    'rekomendasi' => $rekomendasi,
                    'menus' => $bahan->menus->map(fn ($menu) => [
                        'id' => $menu->id,
                        'nama' => $menu->nama,
                        'kategori' => $menu->kategori,
                        'harga' => $menu->harga,
                        'takaran' => (float) $menu->pivot->takaran,
                        'estimasi_porsi' => $menu->estimasi_porsi,
                        'is_active' => (bool) $menu->is_active,
                    ])->values()->all(),
                ],
            ];
        })->all();

        return view('admin.stok', compact(
            'bahans',
            'allBahans',
            'counts',
            'status',
            'kategori',
            'categories',
            'search',
            'detailMap',
            'selectedBahanId',
        ));
    }

    public function storeRestock(Request $request, StockService $stockService): RedirectResponse
    {
        $data = $request->validate([
            'bahan_id' => ['required', 'integer', 'exists:bahans,id'],
            'jumlah' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'bahan_id.required' => 'Pilih bahan baku terlebih dahulu.',
            'jumlah.required' => 'Jumlah restock wajib diisi.',
            'jumlah.min' => 'Jumlah restock minimal 0,01.',
            'alasan.required' => 'Keterangan atau catatan restock wajib diisi.',
        ]);

        try {
            $riwayat = $stockService->recordRestock(
                (int) $data['bahan_id'],
                (float) $data['jumlah'],
                trim($data['alasan']),
                Auth::id(),
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.stok.index')
            ->with('success', "Restock {$riwayat->bahan?->nama} (+{$riwayat->jumlah} {$riwayat->bahan?->satuan}) berhasil dicatat.");
    }

    public function masterBahan(Request $request): View
    {
        $kategori = $request->string('kategori')->toString() ?: 'Semua';
        $status = $request->string('status')->toString() ?: 'semua';
        $search = trim($request->string('q')->toString());

        $allBahans = Bahan::query()
            ->withCount(['menuBahans', 'riwayatStoks'])
            ->orderBy('nama')
            ->get();

        $categories = collect(self::KATEGORI_OPTIONS)
            ->merge($allBahans->pluck('kategori'))
            ->filter()
            ->unique()
            ->values();

        $bahans = $allBahans
            ->when($kategori !== 'Semua', fn ($c) => $c->where('kategori', $kategori))
            ->when(in_array($status, ['aman', 'menipis', 'habis'], true), fn ($c) => $c->filter(fn (Bahan $b) => $b->status_stok === $status))
            ->when($search !== '', fn ($c) => $c->filter(fn (Bahan $b) => str_contains(mb_strtolower($b->nama), mb_strtolower($search))))
            ->values();

        return view('admin.master-bahan', [
            'bahans' => $bahans,
            'categories' => $categories,
            'satuanOptions' => self::SATUAN_OPTIONS,
            'activeKategori' => $kategori,
            'activeStatus' => $status,
            'search' => $search,
        ]);
    }

    public function storeBahan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:bahans,nama'],
            'kategori' => ['required', 'string', 'max:40'],
            'satuan' => ['required', 'string', 'max:20'],
            'stok_fisik' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'stok_minimum' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'harga_beli' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ], [
            'nama.required' => 'Nama bahan wajib diisi.',
            'nama.unique' => 'Nama bahan sudah terdaftar.',
            'kategori.required' => 'Kategori bahan wajib dipilih.',
            'satuan.required' => 'Satuan baku wajib diisi.',
            'stok_fisik.required' => 'Stok awal wajib diisi.',
            'stok_minimum.required' => 'Batas minimum wajib diisi.',
        ]);

        DB::transaction(function () use ($data): void {
            $bahan = Bahan::query()->create([
                'nama' => trim($data['nama']),
                'kategori' => trim($data['kategori']),
                'satuan' => trim($data['satuan']),
                'stok_fisik' => round((float) $data['stok_fisik'], 2),
                'stok_ditahan' => 0,
                'stok_minimum' => round((float) $data['stok_minimum'], 2),
                'harga_beli' => isset($data['harga_beli']) && $data['harga_beli'] !== '' ? (int) $data['harga_beli'] : null,
            ]);

            if ($bahan->stok_fisik > 0) {
                RiwayatStok::query()->create([
                    'bahan_id' => $bahan->id,
                    'jenis' => 'masuk',
                    'jumlah' => $bahan->stok_fisik,
                    'stok_sebelum' => 0,
                    'stok_sesudah' => $bahan->stok_fisik,
                    'alasan' => 'Stok awal master bahan',
                    'user_id' => Auth::id(),
                ]);
            }
        });

        return redirect()->route('admin.master-bahan.index')->with('success', "Bahan {$data['nama']} berhasil ditambahkan.");
    }

    public function updateBahan(Request $request, Bahan $bahan): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('bahans', 'nama')->ignore($bahan->id)],
            'kategori' => ['required', 'string', 'max:40'],
            'satuan' => ['required', 'string', 'max:20'],
            'stok_minimum' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'harga_beli' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ], [
            'nama.required' => 'Nama bahan wajib diisi.',
            'nama.unique' => 'Nama bahan sudah digunakan bahan lain.',
            'kategori.required' => 'Kategori bahan wajib dipilih.',
            'satuan.required' => 'Satuan baku wajib diisi.',
            'stok_minimum.required' => 'Batas minimum wajib diisi.',
        ]);

        $bahan->update([
            'nama' => trim($data['nama']),
            'kategori' => trim($data['kategori']),
            'satuan' => trim($data['satuan']),
            'stok_minimum' => round((float) $data['stok_minimum'], 2),
            'harga_beli' => isset($data['harga_beli']) && $data['harga_beli'] !== '' ? (int) $data['harga_beli'] : null,
        ]);

        return redirect()->route('admin.master-bahan.index')->with('success', "Master bahan {$bahan->nama} berhasil diperbarui.");
    }

    public function destroyBahan(Bahan $bahan): RedirectResponse
    {
        if ($bahan->menuBahans()->exists()) {
            return back()->with('error', "Bahan \"{$bahan->nama}\" masih digunakan pada resep menu sehingga tidak dapat dihapus.");
        }

        if ($bahan->riwayatStoks()->exists()) {
            return back()->with('error', "Bahan \"{$bahan->nama}\" sudah memiliki riwayat mutasi stok sehingga tidak dapat dihapus.");
        }

        $nama = $bahan->nama;
        $bahan->delete();

        return redirect()->route('admin.master-bahan.index')->with('success', "Bahan {$nama} berhasil dihapus.");
    }

    public function mutasi(Request $request): View
    {
        $jenis = $request->string('jenis')->toString() ?: 'semua';
        $bahanId = $request->integer('bahan_id');
        $search = trim($request->string('q')->toString());
        $startDate = $request->string('start_date')->toString() ?: now()->subDays(30)->toDateString();
        $endDate = $request->string('end_date')->toString() ?: now()->toDateString();

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $baseQuery = RiwayatStok::query()
            ->with(['bahan:id,nama,satuan,kategori', 'user:id,name'])
            ->whereBetween('created_at', [$start, $end]);

        if ($bahanId > 0) {
            $baseQuery->where('bahan_id', $bahanId);
        }

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search): void {
                $q->where('alasan', 'like', "%{$search}%")
                    ->orWhereHas('bahan', fn ($b) => $b->where('nama', 'like', "%{$search}%"));
            });
        }

        $summary = [
            'masuk' => (clone $baseQuery)->where('jenis', 'masuk')->count(),
            'keluar' => (clone $baseQuery)->where('jenis', 'keluar')->count(),
        ];

        $query = clone $baseQuery;
        if (in_array($jenis, ['masuk', 'keluar'], true)) {
            $query->where('jenis', $jenis);
        }

        $mutasis = $query->latest('id')->paginate(20)->withQueryString();
        $bahans = Bahan::query()->orderBy('nama')->get(['id', 'nama', 'satuan']);

        return view('admin.mutasi', compact(
            'mutasis',
            'bahans',
            'jenis',
            'bahanId',
            'search',
            'startDate',
            'endDate',
            'summary',
        ));
    }
}
