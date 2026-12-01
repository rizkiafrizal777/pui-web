<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Pengguna;
use App\Models\ShiftKasir;
use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Pesanan;
use App\Models\JenisShift;
use Carbon\Carbon;

class ShiftAdminTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $kasir;
    protected $produk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Pengguna::create([
            'nama'     => 'Admin Toko',
            'email'    => 'admin@ngesis.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]);

        $this->kasir = Pengguna::create([
            'nama'     => 'Rizki Kasir',
            'email'    => 'kasir@ngesis.com',
            'password' => bcrypt('password'),
            'role'     => 'kasir',
        ]);

        $kategori = Kategori::create([
            'nama' => 'Minuman',
        ]);

        $this->produk = Produk::create([
            'nama_produk' => 'Americano Dingin',
            'harga'       => 18000,
            'id_kategori' => $kategori->id,
            'tersedia'    => true,
            'stok'        => 40,
        ]);
    }

    /**
     * 1. Admin dapat melihat dashboard monitoring shift kasir
     */
    public function test_admin_dapat_melihat_dashboard_monitoring_shift(): void
    {
        // Buat satu shift aktif
        $shiftAktif = ShiftKasir::create([
            'id_pengguna' => $this->kasir->id,
            'nama_shift'  => 'pagi',
            'tgl_shift'   => Carbon::today()->toDateString(),
            'jam_mulai'   => '08:00:00',
            'waktu_mulai' => Carbon::now(),
            'modal_awal'  => 100000,
            'status'      => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.shift'));
        $response->assertStatus(200);
        $response->assertSee('Monitoring');
        $response->assertSee($this->kasir->nama);
        $response->assertSee('Sesi Shift Kasir yang Sedang Aktif');
    }

    /**
     * 2. Admin dapat melihat halaman detail sesi shift dan daftar transaksi terkait
     */
    public function test_admin_dapat_melihat_detail_sesi_shift_dengan_transaksi(): void
    {
        $shift = ShiftKasir::create([
            'id_pengguna'    => $this->kasir->id,
            'nama_shift'     => 'sore',
            'tgl_shift'      => Carbon::today()->toDateString(),
            'jam_mulai'      => '15:00:00',
            'waktu_mulai'    => Carbon::now()->subHours(4),
            'modal_awal'     => 150000,
            'status'         => 'selesai',
            'total_penjualan'=> 36000,
            'total_tunai'    => 36000,
            'kas_seharusnya' => 186000,
            'kas_aktual'     => 186000,
            'selisih'        => 0,
        ]);

        // Buat transaksi terhubung
        Pesanan::create([
            'kode_pesanan' => '#2026-999',
            'id_pengguna'  => $this->kasir->id,
            'id_shift'     => $shift->id,
            'total_harga'  => 36000,
            'uang_diterima'=> 50000,
            'kembalian'    => 14000,
            'metode_bayar' => 'tunai',
            'status'       => 'selesai',
            'tgl_pesanan'  => Carbon::now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.shift.show', $shift->id));
        $response->assertStatus(200);
        $response->assertSee('#2026-999');
        $response->assertSee('Rincian Rekonsiliasi Kas Fisik');
        $response->assertSee('Daftar Transaksi Pesanan dalam Sesi Ini');
    }

    /**
     * 3. Admin dapat memeriksa penutupan shift dan memberikan catatan verifikasi
     */
    public function test_admin_dapat_memeriksa_dan_memberi_catatan_penutupan_shift(): void
    {
        $shift = ShiftKasir::create([
            'id_pengguna'        => $this->kasir->id,
            'nama_shift'         => 'pagi',
            'tgl_shift'          => Carbon::today()->toDateString(),
            'jam_mulai'          => '07:00:00',
            'jam_selesai'        => '15:00:00',
            'waktu_mulai'        => Carbon::now()->subHours(8),
            'waktu_selesai'      => Carbon::now(),
            'modal_awal'         => 100000,
            'status'             => 'selesai',
            'status_pemeriksaan' => 'belum_diperiksa',
            'selisih'            => -5000,
            'catatan'            => 'Kurang 5000 uang receh kembalian.',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.shift.periksa', $shift->id), [
            'catatan_admin' => 'Sudah dicek bersama kasir, disetujui toleransi selisih 5000.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $shift->refresh();
        $this->assertEquals('sudah_diperiksa', $shift->status_pemeriksaan);
        $this->assertEquals('Sudah dicek bersama kasir, disetujui toleransi selisih 5000.', $shift->catatan_admin);
        $this->assertEquals($this->admin->id, $shift->diperiksa_oleh);
        $this->assertNotNull($shift->waktu_diperiksa);
    }

    /**
     * 4. Admin tidak bisa memeriksa shift yang masih aktif
     */
    public function test_admin_tidak_bisa_memeriksa_shift_yang_masih_aktif(): void
    {
        $shiftAktif = ShiftKasir::create([
            'id_pengguna' => $this->kasir->id,
            'nama_shift'  => 'malam',
            'tgl_shift'   => Carbon::today()->toDateString(),
            'jam_mulai'   => '23:00:00',
            'status'      => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.shift.periksa', $shiftAktif->id), [
            'catatan_admin' => 'Mencoba memeriksa shift aktif.',
        ]);

        $response->assertSessionHas('error');
        $shiftAktif->refresh();
        $this->assertEquals('belum_diperiksa', $shiftAktif->status_pemeriksaan);
    }

    /**
     * 5. Admin dapat force close shift aktif dengan mencatat alasan dan audit trail
     */
    public function test_admin_dapat_force_close_shift_aktif(): void
    {
        $shift = ShiftKasir::create([
            'id_pengguna' => $this->kasir->id,
            'nama_shift'  => 'pagi',
            'tgl_shift'   => Carbon::today()->toDateString(),
            'jam_mulai'   => '07:00:00',
            'waktu_mulai' => Carbon::now()->subHours(6),
            'modal_awal'  => 100000,
            'status'      => 'aktif',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.shift.forceClose', $shift->id), [
            'alasan_force_close' => 'Kasir berhalangan hadir darurat dan meninggalkan loket.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $shift->refresh();
        $this->assertEquals('selesai', $shift->status);
        $this->assertTrue((bool)$shift->is_force_close);
        $this->assertEquals($this->admin->id, $shift->ditutup_oleh);
        $this->assertEquals('Kasir berhalangan hadir darurat dan meninggalkan loket.', $shift->alasan_force_close);
        $this->assertNotNull($shift->waktu_selesai);
    }

    /**
     * 6. Admin dapat mengelola master jadwal & jenis shift (CRUD)
     */
    public function test_admin_dapat_mengelola_jadwal_shift(): void
    {
        // 1. Tampilkan halaman jadwal shift
        $responseIndex = $this->actingAs($this->admin)->get(route('admin.shift.jadwal'));
        $responseIndex->assertStatus(200);
        $responseIndex->assertSee('Manajemen Jadwal');
        $responseIndex->assertSee('Daftar Jenis Shift');

        // 2. Tambah shift baru
        $responseStore = $this->actingAs($this->admin)->post(route('admin.shift.jadwal.store'), [
            'nama_shift'  => 'middle',
            'jam_mulai'   => '11:00',
            'jam_selesai' => '19:00',
            'keterangan'  => 'Shift bantuan jam sibuk makan siang',
            'is_aktif'    => '1',
        ]);
        $responseStore->assertRedirect(route('admin.shift.jadwal'));
        $this->assertDatabaseHas('jenis_shift', [
            'nama_shift' => 'middle',
            'is_aktif'   => 1,
        ]);

        $shiftMiddle = JenisShift::where('nama_shift', 'middle')->first();

        // 3. Edit shift
        $responseUpdate = $this->actingAs($this->admin)->put(route('admin.shift.jadwal.update', $shiftMiddle->id), [
            'nama_shift'  => 'middle',
            'jam_mulai'   => '12:00',
            'jam_selesai' => '20:00',
            'keterangan'  => 'Shift update jam siang',
            'is_aktif'    => '1',
        ]);
        $responseUpdate->assertRedirect(route('admin.shift.jadwal'));
        $this->assertDatabaseHas('jenis_shift', [
            'id'          => $shiftMiddle->id,
            'jam_mulai'   => '12:00:00',
            'jam_selesai' => '20:00:00',
        ]);

        // 4. Toggle status aktif/nonaktif
        $responseToggle = $this->actingAs($this->admin)->patch(route('admin.shift.jadwal.toggle', $shiftMiddle->id));
        $responseToggle->assertRedirect(route('admin.shift.jadwal'));
        $shiftMiddle->refresh();
        $this->assertFalse((bool)$shiftMiddle->is_aktif);
    }

    /**
     * 7. Laporan penjualan menampilkan rincian metode pembayaran, shift, dan selisih kas
     */
    public function test_admin_dapat_melihat_laporan_penjualan_dengan_filter_shift(): void
    {
        $shift = ShiftKasir::create([
            'id_pengguna'    => $this->kasir->id,
            'nama_shift'     => 'pagi',
            'tgl_shift'      => Carbon::today()->toDateString(),
            'status'         => 'selesai',
            'kas_seharusnya' => 100000,
            'kas_aktual'     => 90000,
            'selisih'        => -10000,
            'catatan'        => 'Selisih 10rb',
        ]);

        Pesanan::create([
            'kode_pesanan' => '#2026-TRX1',
            'id_pengguna'  => $this->kasir->id,
            'id_shift'     => $shift->id,
            'total_harga'  => 36000,
            'metode_bayar' => 'tunai',
            'status'       => 'selesai',
            'tgl_pesanan'  => Carbon::now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('laporan.index', [
            'nama_shift' => 'pagi',
            'id_shift'   => $shift->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Penjualan Tunai (Cash)');
        $response->assertSee('Penjualan Berdasarkan Jenis Shift');
        $response->assertSee('Riwayat Selisih Kas Penutupan Shift');
        $response->assertSee('#2026-TRX1');
    }

    /**
     * 8. Kasir dilarang mengakses halaman admin shift (Role Protection)
     */
    public function test_kasir_dilarang_mengakses_panel_admin_shift(): void
    {
        // Akses web redirect ke /pos sesuai RoleMiddleware
        $response = $this->actingAs($this->kasir)->get(route('admin.shift'));
        $response->assertRedirect('/pos');

        $responseJadwal = $this->actingAs($this->kasir)->get(route('admin.shift.jadwal'));
        $responseJadwal->assertRedirect('/pos');

        // Akses json expectsJson mengembalikan 403 Forbidden
        $responseJson = $this->actingAs($this->kasir)->getJson(route('admin.shift'));
        $responseJson->assertStatus(403);
    }
}
