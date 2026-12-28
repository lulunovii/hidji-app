<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\MenuBahan;
use App\Models\Pengaturan;
use App\Models\Pesanan;
use App\Models\RiwayatStok;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        // 1. Users
        $rina = User::query()->create([
            'name' => 'Rina Pratiwi',
            'email' => 'rina@mail.com',
            'password' => $password,
            'role' => 'pelanggan',
            'is_active' => true,
        ]);

        $dimas = User::query()->create([
            'name' => 'Dimas Saputra',
            'email' => 'dimas@mail.com',
            'password' => $password,
            'role' => 'pelanggan',
            'is_active' => true,
        ]);

        $nadia = User::query()->create([
            'name' => 'Nadia Putri',
            'email' => 'nadia@mail.com',
            'password' => $password,
            'role' => 'pelanggan',
            'is_active' => true,
        ]);

        $sari = User::query()->create([
            'name' => 'Sari Wulandari',
            'email' => 'sari@hidji.id',
            'password' => $password,
            'role' => 'staf',
            'is_active' => true,
        ]);

        $bagas = User::query()->create([
            'name' => 'Bagas Nugroho',
            'email' => 'bagas@hidji.id',
            'password' => $password,
            'role' => 'staf',
            'is_active' => true,
        ]);

        $hendra = User::query()->create([
            'name' => 'Hendra Wijaya',
            'email' => 'hendra@hidji.id',
            'password' => $password,
            'role' => 'admin',
            'is_active' => true,
        ]);

        // 2. System Settings
        Pengaturan::query()->create([
            'kapasitas_slot' => 10,
            'durasi_slot' => 15,
            'batas_bayar_menit' => 15,
            'jam_buka' => '09:00',
            'jam_tutup' => '17:00',
            'updated_by' => $hendra->id,
        ]);

        // 3. Official Hidji Raw Materials & Packaging (Master Bahan + Tambahan)
        $masterData = json_decode(
            file_get_contents(database_path('seeders/data/hidji_master_data.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $bahanByName = [];
        foreach ($masterData['bahans'] as $item) {
            $bahan = Bahan::query()->create([
                'nama' => $item['nama'],
                'kategori' => $item['kategori'],
                'satuan' => $item['satuan'],
                'stok_fisik' => $item['stok_fisik'],
                'stok_ditahan' => 0,
                'stok_minimum' => $item['stok_minimum'],
            ]);
            $bahanByName[$item['nama']] = $bahan;
        }

        // 4. Official Hidji Menus & BOM Recipes
        $menuByName = [];
        foreach ($masterData['menus'] as $item) {
            $ingredientSummary = collect($item['resep'])
                ->pluck(0)
                ->reject(fn (string $n) => in_array($n, ['Cup Reguler', 'Cup Large', 'Tutup cup', 'Sedotan', 'Es batu', 'Air galon'], true))
                ->take(3)
                ->implode(', ');

            $menu = Menu::query()->create([
                'nama' => $item['nama'],
                'kategori' => $item['kategori'],
                'harga' => $item['harga'],
                'deskripsi' => $ingredientSummary !== ''
                    ? "{$item['kategori']} — Racikan {$ingredientSummary}"
                    : "{$item['kategori']} — {$item['nama']}",
                'is_active' => true,
            ]);

            foreach ($item['resep'] as [$bahanNama, $takaran]) {
                $bahan = $bahanByName[$bahanNama] ?? null;
                if ($bahan) {
                    MenuBahan::query()->create([
                        'menu_id' => $menu->id,
                        'bahan_id' => $bahan->id,
                        'takaran' => $takaran,
                    ]);
                }
            }

            $menuByName[$item['nama']] = $menu;
        }

        $icedHidji = $menuByName['Iced Hidji (Reguler)'];
        $butterscotch = $menuByName['Butterscotch Seasalt Cream (Reguler)'];
        $caramelMacchiato = $menuByName['Caramel Macchiato (Reguler)'];
        $chocolate = $menuByName['Chocolate (Reguler)'];
        $americanoHot = $menuByName['Americano Hot'];
        $arenLatte = $menuByName['Aren Latte (Reguler)'];

        // 5. Historical Completed Orders Across Last 7 Days
        $historicalSpec = [
            ['days_ago' => 6, 'user' => $rina, 'slot' => '10:00', 'items' => [[$icedHidji, 2], [$arenLatte, 1]]],
            ['days_ago' => 5, 'user' => $dimas, 'slot' => '11:15', 'items' => [[$caramelMacchiato, 2], [$americanoHot, 1]]],
            ['days_ago' => 4, 'user' => $nadia, 'slot' => '13:30', 'items' => [[$chocolate, 2], [$icedHidji, 2]]],
            ['days_ago' => 3, 'user' => $rina, 'slot' => '09:45', 'items' => [[$butterscotch, 2], [$arenLatte, 2]]],
            ['days_ago' => 2, 'user' => $dimas, 'slot' => '14:00', 'items' => [[$americanoHot, 2], [$caramelMacchiato, 1], [$chocolate, 1]]],
            ['days_ago' => 1, 'user' => $nadia, 'slot' => '15:15', 'items' => [[$icedHidji, 3], [$butterscotch, 1], [$arenLatte, 2]]],
        ];

        foreach ($historicalSpec as $idx => $spec) {
            $day = now()->subDays($spec['days_ago'])->setTime(10, 0);
            $total = 0;
            foreach ($spec['items'] as [$m, $qty]) {
                $total += $m->harga * $qty;
            }

            $pesanan = Pesanan::query()->create([
                'kode_pesanan' => 'HJD-'.$day->format('Ymd').'-00'.($idx + 1),
                'user_id' => $spec['user']->id,
                'tanggal_ambil' => $day->toDateString(),
                'slot_waktu' => $spec['slot'],
                'total_harga' => $total,
                'status' => Pesanan::STATUS_SELESAI,
                'paid_at' => $day->copy()->addMinutes(2),
                'diproses_at' => $day->copy()->addMinutes(5),
                'siap_at' => $day->copy()->addMinutes(12),
                'selesai_at' => $day->copy()->addMinutes(18),
                'petugas_id' => $sari->id,
                'created_at' => $day,
                'updated_at' => $day,
            ]);

            foreach ($spec['items'] as [$m, $qty]) {
                DetailPesanan::query()->create([
                    'pesanan_id' => $pesanan->id,
                    'menu_id' => $m->id,
                    'nama_menu_snapshot' => $m->nama,
                    'jumlah' => $qty,
                    'harga_satuan' => $m->harga,
                    'subtotal' => $m->harga * $qty,
                    'created_at' => $day,
                    'updated_at' => $day,
                ]);
            }
        }

        // 6. Active Orders for Today
        $todayStr = now()->toDateString();
        $todayCodePrefix = 'HJD-'.now()->format('Ymd');

        // Active 1: dibayar
        $ord1 = Pesanan::query()->create([
            'kode_pesanan' => "{$todayCodePrefix}-001",
            'user_id' => $rina->id,
            'tanggal_ambil' => $todayStr,
            'slot_waktu' => '10:30',
            'catatan_pesanan' => 'Tolong disiapkan tepat waktu ya kak.',
            'total_harga' => $icedHidji->harga * 2 + $arenLatte->harga,
            'status' => Pesanan::STATUS_DIBAYAR,
            'paid_at' => now()->subMinutes(10),
        ]);
        DetailPesanan::query()->create([
            'pesanan_id' => $ord1->id,
            'menu_id' => $icedHidji->id,
            'nama_menu_snapshot' => $icedHidji->nama,
            'jumlah' => 2,
            'harga_satuan' => $icedHidji->harga,
            'subtotal' => $icedHidji->harga * 2,
            'catatan_item' => 'Less sugar, es sedang',
        ]);
        DetailPesanan::query()->create([
            'pesanan_id' => $ord1->id,
            'menu_id' => $arenLatte->id,
            'nama_menu_snapshot' => $arenLatte->nama,
            'jumlah' => 1,
            'harga_satuan' => $arenLatte->harga,
            'subtotal' => $arenLatte->harga,
        ]);

        // Active 2: diproses
        $ord2 = Pesanan::query()->create([
            'kode_pesanan' => "{$todayCodePrefix}-002",
            'user_id' => $dimas->id,
            'tanggal_ambil' => $todayStr,
            'slot_waktu' => '10:45',
            'total_harga' => $caramelMacchiato->harga,
            'status' => Pesanan::STATUS_DIPROSES,
            'paid_at' => now()->subMinutes(18),
            'diproses_at' => now()->subMinutes(5),
            'petugas_id' => $sari->id,
        ]);
        DetailPesanan::query()->create([
            'pesanan_id' => $ord2->id,
            'menu_id' => $caramelMacchiato->id,
            'nama_menu_snapshot' => $caramelMacchiato->nama,
            'jumlah' => 1,
            'harga_satuan' => $caramelMacchiato->harga,
            'subtotal' => $caramelMacchiato->harga,
            'catatan_item' => 'Tanpa es',
        ]);

        // Active 3: siap_ambil
        $ord3 = Pesanan::query()->create([
            'kode_pesanan' => "{$todayCodePrefix}-003",
            'user_id' => $nadia->id,
            'tanggal_ambil' => $todayStr,
            'slot_waktu' => '10:15',
            'total_harga' => $chocolate->harga,
            'status' => Pesanan::STATUS_SIAP_AMBIL,
            'paid_at' => now()->subMinutes(25),
            'diproses_at' => now()->subMinutes(15),
            'siap_at' => now()->subMinutes(3),
            'petugas_id' => $bagas->id,
        ]);
        DetailPesanan::query()->create([
            'pesanan_id' => $ord3->id,
            'menu_id' => $chocolate->id,
            'nama_menu_snapshot' => $chocolate->nama,
            'jumlah' => 1,
            'harga_satuan' => $chocolate->harga,
            'subtotal' => $chocolate->harga,
        ]);

        // Active 4: menunggu_bayar (holds ingredients for 1 Americano Hot)
        $ord4 = Pesanan::query()->create([
            'kode_pesanan' => "{$todayCodePrefix}-004",
            'user_id' => $rina->id,
            'tanggal_ambil' => $todayStr,
            'slot_waktu' => '11:00',
            'total_harga' => $americanoHot->harga,
            'status' => Pesanan::STATUS_MENUNGGU_BAYAR,
            'expired_at' => now()->addMinutes(14),
        ]);
        DetailPesanan::query()->create([
            'pesanan_id' => $ord4->id,
            'menu_id' => $americanoHot->id,
            'nama_menu_snapshot' => $americanoHot->nama,
            'jumlah' => 1,
            'harga_satuan' => $americanoHot->harga,
            'subtotal' => $americanoHot->harga,
        ]);
        app(StockService::class)->holdStockForItems([
            ['menu' => $americanoHot, 'jumlah' => 1],
        ]);

        // Cancelled sample for history filter
        $ord5 = Pesanan::query()->create([
            'kode_pesanan' => "{$todayCodePrefix}-005",
            'user_id' => $rina->id,
            'tanggal_ambil' => $todayStr,
            'slot_waktu' => '09:30',
            'total_harga' => $icedHidji->harga,
            'status' => Pesanan::STATUS_DIBATALKAN,
            'expired_at' => now()->subHours(2),
        ]);
        DetailPesanan::query()->create([
            'pesanan_id' => $ord5->id,
            'menu_id' => $icedHidji->id,
            'nama_menu_snapshot' => $icedHidji->nama,
            'jumlah' => 1,
            'harga_satuan' => $icedHidji->harga,
            'subtotal' => $icedHidji->harga,
        ]);

        // 7. Initial Stock History Records (riwayat_stoks)
        $bijiKopi = $bahanByName['Biji kopi'];
        $susuUht = $bahanByName['Susu UHT'];
        $sirupCaramel = $bahanByName['Sirup caramel'];
        $bubukCoklat = $bahanByName['Bubuk coklat'];

        RiwayatStok::query()->create([
            'bahan_id' => $bijiKopi->id,
            'jenis' => 'masuk',
            'jumlah' => 1000,
            'stok_sebelum' => 236,
            'stok_sesudah' => 1236,
            'alasan' => 'Pengiriman rutin roastery pagi',
            'user_id' => $sari->id,
            'created_at' => now()->subDays(2),
        ]);

        RiwayatStok::query()->create([
            'bahan_id' => $susuUht->id,
            'jenis' => 'masuk',
            'jumlah' => 3000,
            'stok_sebelum' => 2000,
            'stok_sesudah' => 5000,
            'alasan' => 'Restock susu UHT mingguan',
            'user_id' => $bagas->id,
            'created_at' => now()->subDays(1),
        ]);

        RiwayatStok::query()->create([
            'bahan_id' => $bijiKopi->id,
            'jenis' => 'keluar',
            'jumlah' => 36,
            'stok_sebelum' => 1236,
            'stok_sesudah' => 1200,
            'alasan' => "Pesanan {$ord1->kode_pesanan}",
            'user_id' => $rina->id,
            'created_at' => now()->subMinutes(10),
        ]);

        RiwayatStok::query()->create([
            'bahan_id' => $sirupCaramel->id,
            'jenis' => 'keluar',
            'jumlah' => 20,
            'stok_sebelum' => 170,
            'stok_sesudah' => 150,
            'alasan' => "Pesanan {$ord2->kode_pesanan}",
            'user_id' => $dimas->id,
            'created_at' => now()->subMinutes(18),
        ]);

        RiwayatStok::query()->create([
            'bahan_id' => $bubukCoklat->id,
            'jenis' => 'keluar',
            'jumlah' => 30,
            'stok_sebelum' => 363.33,
            'stok_sesudah' => 333.33,
            'alasan' => "Pesanan {$ord3->kode_pesanan}",
            'user_id' => $nadia->id,
            'created_at' => now()->subMinutes(25),
        ]);
    }
}
