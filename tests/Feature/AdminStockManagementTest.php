<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\RiwayatStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStockManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_staff_and_admin_can_login_and_access_role_dashboards(): void
    {
        $this->post('/login', [
            'email' => 'sari@hidji.id',
            'password' => 'password123',
        ])->assertRedirect('/staf/antrean');

        $this->get('/staf/antrean')->assertStatus(200);
        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email' => 'hendra@hidji.id',
            'password' => 'password123',
        ])->assertRedirect('/admin/dashboard');

        $this->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertSee('Dasbor Manajemen Stok')
            ->assertSee('Komposisi Status Stok')
            ->assertSee('Prioritas Restock');
    }

    public function test_admin_stock_management_screens_render_without_proyeksi_ai_or_kas(): void
    {
        $admin = User::query()->where('email', 'hendra@hidji.id')->firstOrFail();

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertDontSee('Proyeksi')
            ->assertDontSee('Asisten AI')
            ->assertDontSee('Penarikan Kas')
            ->assertDontSee('Koreksi Stok')
            ->assertDontSee('Draft Pesanan')
            ->assertSee('lg:sticky', false);

        $this->actingAs($admin)->get('/admin/stok')
            ->assertStatus(200)
            ->assertSee('Stok &amp; Bahan Baku', false)
            ->assertSee('Menu yang Terdampak')
            ->assertSee('Detail');
        $this->actingAs($admin)->get('/admin/restock')->assertStatus(405);
        $this->actingAs($admin)->get('/admin/koreksi-stok')->assertStatus(404);
        $this->actingAs($admin)->get('/admin/master-bahan')->assertStatus(200)->assertSee('Katalog Master Bahan Baku');
        $this->actingAs($admin)->get('/admin/mutasi')->assertStatus(200)->assertSee('Riwayat Mutasi Stok');

        // Verify no Add On menus and only 3 materials need restock
        $this->get('/menu')->assertStatus(200)->assertDontSee('Add On');
        $this->actingAs($admin)->get('/admin/menu')->assertStatus(200)->assertDontSee('Add On');

        $lowCount = Bahan::query()->get()->filter(fn (Bahan $b) => in_array($b->status_stok, ['menipis', 'habis'], true))->count();
        $this->assertSame(3, $lowCount);

        // Staff stok also has sticky sidebar and Detail modal with impacted menus
        $staf = User::query()->where('email', 'sari@hidji.id')->firstOrFail();
        $this->actingAs($staf)->get('/staf/stok')
            ->assertStatus(200)
            ->assertSee('lg:sticky', false)
            ->assertSee('Menu yang Terdampak')
            ->assertSee('Detail');
    }

    public function test_admin_can_crud_master_bahan_and_prevent_deleting_used_bahan(): void
    {
        $admin = User::query()->where('email', 'hendra@hidji.id')->firstOrFail();
        $arabika = Bahan::query()->where('nama', 'Biji kopi')->firstOrFail();

        // Create new bahan with initial stock
        $this->actingAs($admin)->post('/admin/master-bahan', [
            'nama' => 'Sirup Hazelnut',
            'kategori' => 'Sirup & Pemanis',
            'satuan' => 'ml',
            'stok_fisik' => 500,
            'stok_minimum' => 100,
            'harga_beli' => 42000,
        ])->assertRedirect('/admin/master-bahan');

        $hazelnut = Bahan::query()->where('nama', 'Sirup Hazelnut')->firstOrFail();
        $this->assertEquals(500, $hazelnut->stok_fisik);
        $this->assertDatabaseHas('riwayat_stoks', [
            'bahan_id' => $hazelnut->id,
            'jenis' => 'masuk',
            'jumlah' => 500,
        ]);

        // Update master bahan metadata
        $this->actingAs($admin)->put("/admin/master-bahan/{$hazelnut->id}", [
            'nama' => 'Sirup Hazelnut Roasted',
            'kategori' => 'Sirup & Pemanis',
            'satuan' => 'ml',
            'stok_minimum' => 150,
            'harga_beli' => 45000,
        ])->assertRedirect('/admin/master-bahan');

        $hazelnut->refresh();
        $this->assertSame('Sirup Hazelnut Roasted', $hazelnut->nama);
        $this->assertEquals(150, $hazelnut->stok_minimum);

        // Cannot delete bahan used in menu recipes
        $this->actingAs($admin)->delete("/admin/master-bahan/{$arabika->id}")
            ->assertRedirect();
        $this->assertDatabaseHas('bahans', ['id' => $arabika->id]);

        // Can delete unused bahan without history
        $unused = Bahan::query()->create([
            'nama' => 'Sedotan Kertas',
            'kategori' => 'Kemasan',
            'satuan' => 'pcs',
            'stok_fisik' => 0,
            'stok_ditahan' => 0,
            'stok_minimum' => 50,
        ]);

        $this->actingAs($admin)->delete("/admin/master-bahan/{$unused->id}")
            ->assertRedirect('/admin/master-bahan');
        $this->assertDatabaseMissing('bahans', ['id' => $unused->id]);
    }

    public function test_admin_can_record_restock_from_stok_page(): void
    {
        $admin = User::query()->where('email', 'hendra@hidji.id')->firstOrFail();
        $matcha = Bahan::query()->where('nama', 'Bubuk matcha')->firstOrFail();

        // Admin restock
        $this->actingAs($admin)->post('/admin/restock', [
            'bahan_id' => $matcha->id,
            'jumlah' => 400,
            'alasan' => 'Restock supplier matcha',
        ])->assertRedirect('/admin/stok');

        $matcha->refresh();
        $this->assertEquals(400, $matcha->stok_fisik);
        $this->assertSame('aman', $matcha->status_stok);

        $this->actingAs($admin)->get('/admin/mutasi?jenis=masuk')
            ->assertStatus(200)
            ->assertSee('Restock supplier matcha');
    }
}
