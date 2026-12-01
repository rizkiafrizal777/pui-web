<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Pengguna;
use App\Models\ShiftKasir;
use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Pesanan;
use Carbon\Carbon;

class ShiftKasirTest extends TestCase
{
    use RefreshDatabase;

    protected $kasir;
    protected $produk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kasir = Pengguna::create([
            'nama'     => 'Budi Kasir',
            'email'    => 'kasir@ngesis.com',
            'password' => bcrypt('password'),
            'role'     => 'kasir',
        ]);

        $kategori = Kategori::create([
            'nama' => 'Minuman',
        ]);

        $this->produk = Produk::create([
            'nama_produk' => 'Kopi Susu Gula Aren',
            'harga'       => 20000,
            'id_kategori' => $kategori->id,
            'tersedia'    => true,
            'stok'        => 50,
        ]);
    }

    /**
     * 1. Kasir dapat memulai shift dan memasukkan modal awal
     */
    public function test_kasir_dapat_memulai_shift_dengan_modal_awal(): void
    {
        $response = $this->actingAs($this->kasir)
            ->post(route('kasir.shift.mulai'), [
                'nama_shift' => 'pagi',
                'modal_awal' => '100.000',
            ]);

        $response->assertRedirect(route('kasir.shift'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('shift_kasir', [
            'id_pengguna' => $this->kasir->id,
            'nama_shift'  => 'pagi',
            'status'      => 'aktif',
            'modal_awal'  => 100000,
        ]);

        $shift = ShiftKasir::where('id_pengguna', $this->kasir->id)->first();
        $this->assertNotNull($shift->waktu_mulai);
        $this->assertNotNull($shift->jam_mulai);

        // Pastikan halaman dashboard shift dapat dimuat dengan sempurna tanpa error parsing waktu
        $viewResponse = $this->actingAs($this->kasir)->get(route('kasir.shift'));
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('Sesi Shift Sedang Berjalan');
    }

    /**
     * Test tampilan shift dengan data tanggal lama (legacy format tanpa waktu_mulai)
     */
    public function test_dashboard_shift_dapat_menampilkan_shift_legacy_tanpa_error_parsing_waktu(): void
    {
        ShiftKasir::create([
            'id_pengguna' => $this->kasir->id,
            'nama_shift'  => 'sore',
            'tgl_shift'   => '2026-10-01',
            'jam_mulai'   => '16:05:21',
            'waktu_mulai' => null, // Simulasi data lama sebelum kolom waktu_mulai ada
            'modal_awal'  => 100000,
            'status'      => 'aktif',
        ]);

        $response = $this->actingAs($this->kasir)->get(route('kasir.shift'));
        $response->assertStatus(200);
        $response->assertSee('Sesi Shift Sedang Berjalan');
    }
    public function test_validasi_modal_awal_tidak_boleh_negatif_atau_kosong(): void
    {
        // Test modal kosong
        $response = $this->actingAs($this->kasir)
            ->post(route('kasir.shift.mulai'), [
                'nama_shift' => 'pagi',
                'modal_awal' => '',
            ]);
        $response->assertSessionHasErrors('modal_awal');

        // Test modal negatif
        $responseNegatif = $this->actingAs($this->kasir)
            ->post(route('kasir.shift.mulai'), [
                'nama_shift' => 'pagi',
                'modal_awal' => -50000,
            ]);
        $responseNegatif->assertSessionHasErrors('modal_awal');
    }

    /**
     * 3. Kasir tidak bisa memulai shift baru jika masih memiliki shift aktif
     */
    public function test_kasir_tidak_bisa_membuat_shift_ganda_jika_masih_ada_shift_aktif(): void
    {
        // Buat shift pertama
        ShiftKasir::create([
            'id_pengguna' => $this->kasir->id,
            'nama_shift'  => 'pagi',
            'tgl_shift'   => Carbon::today()->toDateString(),
            'jam_mulai'   => '08:00:00',
            'waktu_mulai' => Carbon::now(),
            'modal_awal'  => 100000,
            'status'      => 'aktif',
        ]);

        // Coba mulai shift kedua
        $response = $this->actingAs($this->kasir)
            ->post(route('kasir.shift.mulai'), [
                'nama_shift' => 'sore',
                'modal_awal' => 200000,
            ]);

        $response->assertRedirect(route('kasir.shift'));
        $response->assertSessionHas('error');

        // Pastikan hanya ada 1 shift di database
        $this->assertEquals(1, ShiftKasir::where('id_pengguna', $this->kasir->id)->count());
    }

    /**
     * 4. POS menolak transaksi baru jika tidak ada shift aktif
     */
    public function test_pos_menolak_transaksi_jika_tidak_ada_shift_aktif(): void
    {
        $response = $this->actingAs($this->kasir)
            ->postJson(route('pos.bayar'), [
                'items' => [
                    ['id_produk' => $this->produk->id, 'jumlah' => 1]
                ],
                'metode_bayar' => 'tunai',
                'uang_diterima'=> 50000,
            ]);

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
        ]);
        $this->assertEquals(0, Pesanan::count());
    }

    /**
     * 5. Setiap transaksi POS baru otomatis terhubung ke ID sesi shift aktif
     */
    public function test_transaksi_pos_otomatis_terhubung_ke_sesi_shift_aktif(): void
    {
        $shift = ShiftKasir::create([
            'id_pengguna' => $this->kasir->id,
            'nama_shift'  => 'pagi',
            'tgl_shift'   => Carbon::today()->toDateString(),
            'jam_mulai'   => '08:00:00',
            'waktu_mulai' => Carbon::now(),
            'modal_awal'  => 100000,
            'status'      => 'aktif',
        ]);

        $response = $this->actingAs($this->kasir)
            ->postJson(route('pos.bayar'), [
                'items' => [
                    ['id_produk' => $this->produk->id, 'jumlah' => 2]
                ],
                'metode_bayar' => 'tunai',
                'uang_diterima'=> 50000,
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $pesanan = Pesanan::first();
        $this->assertNotNull($pesanan);
        $this->assertEquals($shift->id, $pesanan->id_shift);
        $this->assertEquals(40000, $pesanan->total_harga);
        $this->assertEquals(10000, $pesanan->kembalian);
    }

    /**
     * 6. Mengakhiri shift dan rekonsiliasi kas berhasil
     */
    public function test_akhiri_shift_dan_rekonsiliasi_kas_berhasil(): void
    {
        $shift = ShiftKasir::create([
            'id_pengguna' => $this->kasir->id,
            'nama_shift'  => 'pagi',
            'tgl_shift'   => Carbon::today()->toDateString(),
            'jam_mulai'   => '08:00:00',
            'waktu_mulai' => Carbon::now(),
            'modal_awal'  => 100000,
            'status'      => 'aktif',
        ]);

        // Transaksi tunai Rp 40.000
        Pesanan::create([
            'kode_pesanan' => '#2026-001',
            'id_pengguna'  => $this->kasir->id,
            'id_shift'     => $shift->id,
            'total_harga'  => 40000,
            'uang_diterima'=> 50000,
            'kembalian'    => 10000,
            'metode_bayar' => 'tunai',
            'status'       => 'selesai',
            'tgl_pesanan'  => Carbon::now(),
        ]);

        // Kas seharusnya = 100.000 (modal) + 40.000 (tunai) - 0 (pengeluaran) = 140.000
        $response = $this->actingAs($this->kasir)
            ->post(route('kasir.shift.selesai'), [
                'kas_aktual'        => '140.000',
                'pengeluaran_tunai' => '0',
                'catatan'           => 'Semua uang fisik cocok dan pas.',
            ]);

        $response->assertRedirect(route('kasir.shift'));
        $response->assertSessionHas('success');

        $shift->refresh();
        $this->assertEquals('selesai', $shift->status);
        $this->assertEquals(40000, $shift->total_penjualan);
        $this->assertEquals(40000, $shift->total_tunai);
        $this->assertEquals(1, $shift->jumlah_transaksi);
        $this->assertEquals(140000, $shift->kas_seharusnya);
        $this->assertEquals(140000, $shift->kas_aktual);
        $this->assertEquals(0, $shift->selisih);
        $this->assertNotNull($shift->waktu_selesai);
    }

    /**
     * 7. Akhiri shift wajib mengisi catatan jika terdapat selisih kas
     */
    public function test_akhiri_shift_wajib_catatan_jika_ada_selisih(): void
    {
        $shift = ShiftKasir::create([
            'id_pengguna' => $this->kasir->id,
            'nama_shift'  => 'pagi',
            'tgl_shift'   => Carbon::today()->toDateString(),
            'jam_mulai'   => '08:00:00',
            'waktu_mulai' => Carbon::now(),
            'modal_awal'  => 100000,
            'status'      => 'aktif',
        ]);

        // Kas seharusnya = 100.000. Kasir input kas_aktual = 90.000 (kurang 10.000) tanpa catatan
        $responseGagal = $this->actingAs($this->kasir)
            ->post(route('kasir.shift.selesai'), [
                'kas_aktual'        => '90.000',
                'pengeluaran_tunai' => '0',
                'catatan'           => '',
            ]);

        $responseGagal->assertSessionHas('error');
        $shift->refresh();
        $this->assertEquals('aktif', $shift->status); // Belum tertutup

        // Sekarang kirim dengan catatan
        $responseSukses = $this->actingAs($this->kasir)
            ->post(route('kasir.shift.selesai'), [
                'kas_aktual'        => '90.000',
                'pengeluaran_tunai' => '0',
                'catatan'           => 'Uang Rp 10.000 terselip di laci bawah.',
            ]);

        $responseSukses->assertRedirect(route('kasir.shift'));
        $responseSukses->assertSessionHas('success');

        $shift->refresh();
        $this->assertEquals('selesai', $shift->status);
        $this->assertEquals(-10000, $shift->selisih);
        $this->assertEquals('Uang Rp 10.000 terselip di laci bawah.', $shift->catatan);
    }

    /**
     * 8. Shift malam yang melewati tengah malam tetap dianggap satu sesi aktif
     */
    public function test_shift_malam_yang_melewati_tengah_malam_tetap_aktif(): void
    {
        // Buat shift kemarin malam pukul 23:00
        $kemarin = Carbon::yesterday()->toDateString();
        $shift = ShiftKasir::create([
            'id_pengguna' => $this->kasir->id,
            'nama_shift'  => 'malam',
            'tgl_shift'   => $kemarin,
            'jam_mulai'   => '23:00:00',
            'waktu_mulai' => Carbon::yesterday()->setTime(23, 0),
            'modal_awal'  => 150000,
            'status'      => 'aktif',
        ]);

        // Transaksi hari ini (melewati tengah malam)
        $response = $this->actingAs($this->kasir)
            ->postJson(route('pos.bayar'), [
                'items' => [
                    ['id_produk' => $this->produk->id, 'jumlah' => 1]
                ],
                'metode_bayar' => 'tunai',
                'uang_diterima'=> 20000,
            ]);

        $response->assertStatus(200);
        $pesanan = Pesanan::first();
        $this->assertEquals($shift->id, $pesanan->id_shift);
    }

    /**
     * 9. Kasir hanya dapat melihat detail sesi miliknya sendiri
     */
    public function test_kasir_hanya_dapat_melihat_detail_shift_miliknya(): void
    {
        $kasirLain = Pengguna::create([
            'nama'     => 'Siti Kasir',
            'email'    => 'siti@ngesis.com',
            'password' => bcrypt('password'),
            'role'     => 'kasir',
        ]);

        $shiftKasirLain = ShiftKasir::create([
            'id_pengguna' => $kasirLain->id,
            'nama_shift'  => 'sore',
            'tgl_shift'   => Carbon::today()->toDateString(),
            'jam_mulai'   => '15:00:00',
            'modal_awal'  => 100000,
            'status'      => 'selesai',
        ]);

        // Kasir coba akses detail shift milik kasir lain
        $response = $this->actingAs($this->kasir)
            ->get(route('kasir.shift.detail', ['id' => $shiftKasirLain->id]));

        $response->assertStatus(404);
    }

    /**
     * 10. Admin dapat force close shift aktif
     */
    public function test_admin_dapat_force_close_shift_aktif(): void
    {
        $admin = Pengguna::create([
            'nama'     => 'Admin Utama',
            'email'    => 'admin@ngesis.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);

        $shift = ShiftKasir::create([
            'id_pengguna' => $this->kasir->id,
            'nama_shift'  => 'pagi',
            'tgl_shift'   => Carbon::today()->toDateString(),
            'jam_mulai'   => '07:00:00',
            'waktu_mulai' => Carbon::now()->subHours(5),
            'modal_awal'  => 100000,
            'status'      => 'aktif',
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.shift.forceClose', ['id' => $shift->id]), [
                'alasan_force_close' => 'Kasir sakit mendadak dan shift digantikan.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $shift->refresh();
        $this->assertEquals('selesai', $shift->status);
        $this->assertTrue((bool) $shift->is_force_close);
        $this->assertEquals($admin->id, $shift->ditutup_oleh);
        $this->assertEquals('Kasir sakit mendadak dan shift digantikan.', $shift->alasan_force_close);
    }

    /**
     * 11. API Shift Kasir (Flutter / Mobile integration)
     */
    public function test_api_shift_kasir_mulai_dan_selesai(): void
    {
        // 1. Cek status saat belum ada shift
        $responseStatus = $this->actingAs($this->kasir, 'sanctum')
            ->getJson('/api/shift/status');
        $responseStatus->assertStatus(200);
        $responseStatus->assertJson(['shift_aktif' => false]);

        // 2. Mulai shift via API
        $responseMulai = $this->actingAs($this->kasir, 'sanctum')
            ->postJson('/api/shift/mulai', [
                'nama_shift' => 'pagi',
                'modal_awal' => 120000,
            ]);
        $responseMulai->assertStatus(201);
        $responseMulai->assertJson(['success' => true]);

        // 3. Selesaikan shift via API
        $responseSelesai = $this->actingAs($this->kasir, 'sanctum')
            ->postJson('/api/shift/selesai', [
                'kas_aktual'        => 120000,
                'pengeluaran_tunai' => 0,
                'catatan'           => 'Shift selesai lancar.',
            ]);
        $responseSelesai->assertStatus(200);
        $responseSelesai->assertJson(['success' => true]);

        $this->assertDatabaseHas('shift_kasir', [
            'id_pengguna' => $this->kasir->id,
            'status'      => 'selesai',
            'modal_awal'  => 120000,
            'kas_aktual'  => 120000,
        ]);
    }
}

