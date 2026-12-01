<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Produk;
use App\Models\ShiftKasir;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $kasir;
    private ShiftKasir $shift;
    private Produk $produk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kasir = Pengguna::create([
            'nama' => 'Kasir Satu',
            'email' => 'kasir-satu@example.test',
            'password' => bcrypt('password'),
            'role' => 'kasir',
        ]);

        $kategori = Kategori::create(['nama' => 'Minuman']);
        $this->produk = Produk::create([
            'nama_produk' => 'Kopi',
            'harga' => 10000,
            'id_kategori' => $kategori->id,
            'tersedia' => true,
            'stok' => 5,
        ]);

        $this->shift = ShiftKasir::create([
            'id_pengguna' => $this->kasir->id,
            'nama_shift' => 'pagi',
            'tgl_shift' => now()->toDateString(),
            'jam_mulai' => '08:00:00',
            'waktu_mulai' => now(),
            'status' => 'aktif',
        ]);
    }

    public function test_api_checkout_mengurangi_stok_dan_menolak_jumlah_melebihi_stok(): void
    {
        $response = $this->actingAs($this->kasir, 'sanctum')->postJson('/api/pesanan', [
            'items' => [['id_produk' => $this->produk->id, 'jumlah' => 2]],
            'metode_bayar' => 'qris',
        ]);

        $response->assertCreated();
        $this->assertSame(3, $this->produk->fresh()->stok);

        $this->actingAs($this->kasir, 'sanctum')->postJson('/api/pesanan', [
            'items' => [['id_produk' => $this->produk->id, 'jumlah' => 4]],
            'metode_bayar' => 'qris',
        ])->assertUnprocessable();

        $this->assertSame(3, $this->produk->fresh()->stok);
    }

    public function test_api_checkout_menggabungkan_baris_produk_untuk_pemeriksaan_stok(): void
    {
        $this->actingAs($this->kasir, 'sanctum')->postJson('/api/pesanan', [
            'items' => [
                ['id_produk' => $this->produk->id, 'jumlah' => 3],
                ['id_produk' => $this->produk->id, 'jumlah' => 3],
            ],
            'metode_bayar' => 'qris',
        ])->assertUnprocessable();

        $this->assertSame(5, $this->produk->fresh()->stok);
        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_checkout_web_menggabungkan_baris_produk_sebelum_mengurangi_stok(): void
    {
        $this->actingAs($this->kasir)->postJson(route('pos.bayar'), [
            'items' => [
                ['id_produk' => $this->produk->id, 'jumlah' => 2],
                ['id_produk' => $this->produk->id, 'jumlah' => 2],
            ],
            'metode_bayar' => 'tunai',
            'uang_diterima' => 50000,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertSame(1, $this->produk->fresh()->stok);
        $this->assertDatabaseCount('item_pesanan', 1);
        $this->assertDatabaseHas('item_pesanan', ['jumlah' => 4, 'harga_satuan' => 10000]);
    }

    public function test_kasir_tidak_dapat_membaca_detail_pesanan_kasir_lain(): void
    {
        $kasirLain = Pengguna::create([
            'nama' => 'Kasir Dua',
            'email' => 'kasir-dua@example.test',
            'password' => bcrypt('password'),
            'role' => 'kasir',
        ]);
        $pesanan = \App\Models\Pesanan::create([
            'kode_pesanan' => '#2026-001',
            'id_pengguna' => $kasirLain->id,
            'id_shift' => $this->shift->id,
            'total_harga' => 10000,
            'metode_bayar' => 'qris',
            'status' => 'selesai',
            'tgl_pesanan' => now(),
        ]);

        $this->actingAs($this->kasir, 'sanctum')
            ->getJson('/api/pesanan/' . $pesanan->id)
            ->assertNotFound();

        $this->actingAs($this->kasir)
            ->get(route('pos.struk', $pesanan->id))
            ->assertNotFound();
        $this->actingAs($this->kasir)
            ->get(route('pos.selesai', $pesanan->id))
            ->assertNotFound();
    }

    public function test_admin_tidak_dapat_membuat_transaksi_kasir_melalui_api(): void
    {
        $admin = Pengguna::create([
            'nama' => 'Admin',
            'email' => 'admin@example.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        ShiftKasir::create([
            'id_pengguna' => $admin->id,
            'nama_shift' => 'pagi',
            'tgl_shift' => now()->toDateString(),
            'jam_mulai' => '08:00:00',
            'waktu_mulai' => now(),
            'status' => 'aktif',
        ]);

        $this->actingAs($admin, 'sanctum')->postJson('/api/pesanan', [
            'items' => [['id_produk' => $this->produk->id, 'jumlah' => 1]],
            'metode_bayar' => 'qris',
        ])->assertForbidden();

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertSame(5, $this->produk->fresh()->stok);
    }
}
