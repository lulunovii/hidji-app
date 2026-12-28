<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\Menu;
use App\Models\RiwayatStok;
use App\Services\StockService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(StockService $stockService): View
    {
        $stockService->releaseExpiredOrders();

        $allBahans = Bahan::query()
            ->with('menus:id,nama')
            ->orderBy('nama')
            ->get();

        $totalBahan = $allBahans->count();
        $stokAmanCount = $allBahans->filter(fn (Bahan $b) => $b->status_stok === 'aman')->count();
        $stokMenipisCount = $allBahans->filter(fn (Bahan $b) => $b->status_stok === 'menipis')->count();
        $stokHabisCount = $allBahans->filter(fn (Bahan $b) => $b->status_stok === 'habis')->count();
        $perluRestockCount = $stokMenipisCount + $stokHabisCount;

        $priorityRestocks = $allBahans
            ->filter(fn (Bahan $b) => in_array($b->status_stok, ['habis', 'menipis'], true))
            ->sortBy(fn (Bahan $b) => $b->status_stok === 'habis' ? 0 : 1)
            ->values()
            ->map(function (Bahan $bahan): array {
                $targetStok = max($bahan->stok_minimum * 2, $bahan->stok_minimum + 1);
                $rekomendasi = max(1, $targetStok - $bahan->stok_tersedia);

                return [
                    'bahan' => $bahan,
                    'rekomendasi' => $rekomendasi,
                ];
            });

        $today = now()->toDateString();
        $mutasiHariIni = RiwayatStok::query()
            ->whereDate('created_at', $today)
            ->count();

        $recentMutations = RiwayatStok::query()
            ->with(['bahan:id,nama,satuan', 'user:id,name'])
            ->latest('id')
            ->take(8)
            ->get();

        $stockByCategory = $allBahans
            ->groupBy('kategori')
            ->map(function ($items, string $kategori): array {
                return [
                    'kategori' => $kategori,
                    'total' => $items->count(),
                    'aman' => $items->filter(fn (Bahan $b) => $b->status_stok === 'aman')->count(),
                    'perhatian' => $items->filter(fn (Bahan $b) => in_array($b->status_stok, ['menipis', 'habis'], true))->count(),
                ];
            })
            ->sortBy('kategori')
            ->values();

        $menuTanpaResep = Menu::query()
            ->where('is_active', true)
            ->doesntHave('menuBahans')
            ->count();

        return view('admin.dashboard', compact(
            'totalBahan',
            'stokAmanCount',
            'stokMenipisCount',
            'stokHabisCount',
            'perluRestockCount',
            'priorityRestocks',
            'mutasiHariIni',
            'recentMutations',
            'stockByCategory',
            'menuTanpaResep',
        ));
    }
}
