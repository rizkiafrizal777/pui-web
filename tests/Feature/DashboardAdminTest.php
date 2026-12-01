<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Pengguna;
use App\Models\Produk;
use App\Models\Kategori;
use App\Models\Pesanan;
use App\Models\ItemPesanan;
use App\Models\ShiftKasir;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;

class DashboardAdminTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $kasir;
    protected $kategori;
    protected $kopiA;
    protected $kopiB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Pengguna::create([
            'nama'     => 'Admin Toko',
            'email'    => 'admin@ngesis.test',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
        ]);

        $this->kasir = Pengguna::create([
            'nama'     => 'Kasir Satu',
            'email'    => 'kasir1@ngesis.test',
            'password' => Hash::make('password123'),
            'role'     => 'kasir',
        ]);

        $this->kategori = Kategori::create([
            'nama'      => 'Coffee',
            'deskripsi' => 'Aneka Minuman Kopi',
        ]);

        $this->kopiA = Produk::create([
            'nama_produk'  => 'Kopi Susu Gula Aren',
            'harga'        => 18000,
            'id_kategori'  => $this->kategori->id,
            'stok'         => 20,
            'stok_minimum' => 5,
            'tersedia'     => 1,
        ]);

        $this->kopiB = Produk::create([
            'nama_produk'  => 'Americano Ice',
            'harga'        => 15000,
            'id_kategori'  => $this->kategori->id,
            'stok'         => 3, // Di bawah stok minimum 5
            'stok_minimum' => 5,
            'tersedia'     => 1,
        ]);
    }

    /**
     * 1. Halaman dashboard hanya dapat diakses oleh admin
     */
    public function test_halaman_dashboard_hanya_dapat_diakses_oleh_admin(): void
    {
        // Admin dapat mengakses dashboard
        $responseAdmin = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee('Performa Bisnis');

        // Kasir diredirect ke /pos
        $responseKasir = $this->actingAs($this->kasir)->get(route('admin.dashboard'));
        $responseKasir->assertRedirect('/pos');

        // Unauthenticated diredirect ke login (/)
        auth()->logout();
        $responseGuest = $this->get(route('admin.dashboard'));
        $responseGuest->assertRedirect('/');
    }

    /**
     * 2. Perhitungan KPI cards mengecualikan pesanan batal dan hanya menghitung status selesai
     */
    public function test_kpi_cards_hanya_menghitung_pesanan_selesai(): void
    {
        $now = Carbon::now();

        // Pesanan 1: Selesai, Rp 36.000 (2 unit Kopi A)
        $p1 = Pesanan::create([
            'kode_pesanan' => 'TRX-001',
            'id_pengguna'  => $this->kasir->id,
            'total_harga'  => 36000,
            'metode_bayar' => 'tunai',
            'status'       => 'selesai',
            'tgl_pesanan'  => $now,
        ]);
        ItemPesanan::create([
            'id_pesanan'   => $p1->id,
            'id_produk'    => $this->kopiA->id,
            'jumlah'       => 2,
            'harga_satuan' => 18000,
            'subtotal'     => 36000,
        ]);

        // Pesanan 2: Selesai, Rp 15.000 (1 unit Kopi B)
        $p2 = Pesanan::create([
            'kode_pesanan' => 'TRX-002',
            'id_pengguna'  => $this->kasir->id,
            'total_harga'  => 15000,
            'metode_bayar' => 'qris',
            'status'       => 'selesai',
            'tgl_pesanan'  => $now,
        ]);
        ItemPesanan::create([
            'id_pesanan'   => $p2->id,
            'id_produk'    => $this->kopiB->id,
            'jumlah'       => 1,
            'harga_satuan' => 15000,
            'subtotal'     => 15000,
        ]);

        // Pesanan 3: BATAL, Rp 50.000 (TIDAK BOLEH DIHITUNG)
        $p3 = Pesanan::create([
            'kode_pesanan' => 'TRX-BATAL',
            'id_pengguna'  => $this->kasir->id,
            'total_harga'  => 50000,
            'metode_bayar' => 'tunai',
            'status'       => 'batal',
            'tgl_pesanan'  => $now,
        ]);
        ItemPesanan::create([
            'id_pesanan'   => $p3->id,
            'id_produk'    => $this->kopiA->id,
            'jumlah'       => 3,
            'harga_satuan' => 18000,
            'subtotal'     => 54000,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard', ['periode' => 'today']));
        $response->assertStatus(200);

        // Total omzet: 36.000 + 15.000 = 51.000
        $response->assertViewHas('omzet', 51000.0);
        // Transaksi selesai: 2
        $response->assertViewHas('transaksi', 2);
        // Rata-rata transaksi (AOV): 51.000 / 2 = 25.500
        $response->assertViewHas('aov', 25500.0);
        // Unit terjual: 2 + 1 = 3 unit
        $response->assertViewHas('unitTerjual', 3);
    }

    /**
     * 3. Filter periode 7 hari, 30 hari, bulan ini, dan kustom
     */
    public function test_filter_periode_global(): void
    {
        $today = Carbon::today();

        // Pesanan hari ini
        Pesanan::create([
            'kode_pesanan' => 'TRX-TODAY',
            'id_pengguna'  => $this->kasir->id,
            'total_harga'  => 20000,
            'metode_bayar' => 'tunai',
            'status'       => 'selesai',
            'tgl_pesanan'  => $today->copy()->setHour(10),
        ]);

        // Pesanan 5 hari lalu (termasuk di 7 hari terakhir)
        Pesanan::create([
            'kode_pesanan' => 'TRX-5DAYS',
            'id_pengguna'  => $this->kasir->id,
            'total_harga'  => 30000,
            'metode_bayar' => 'qris',
            'status'       => 'selesai',
            'tgl_pesanan'  => $today->copy()->subDays(5)->setHour(14),
        ]);

        // Pesanan 15 hari lalu (termasuk di 30 hari terakhir, tidak masuk di 7 hari)
        Pesanan::create([
            'kode_pesanan' => 'TRX-15DAYS',
            'id_pengguna'  => $this->kasir->id,
            'total_harga'  => 50000,
            'metode_bayar' => 'transfer',
            'status'       => 'selesai',
            'tgl_pesanan'  => $today->copy()->subDays(15)->setHour(12),
        ]);

        // Uji filter 7_days: harusnya 20.000 + 30.000 = 50.000
        $res7 = $this->actingAs($this->admin)->get(route('admin.dashboard', ['periode' => '7_days']));
        $res7->assertStatus(200);
        $res7->assertViewHas('omzet', 50000.0);
        $res7->assertViewHas('transaksi', 2);

        // Uji filter 30_days: harusnya 20.000 + 30.000 + 50.000 = 100.000
        $res30 = $this->actingAs($this->admin)->get(route('admin.dashboard', ['periode' => '30_days']));
        $res30->assertStatus(200);
        $res30->assertViewHas('omzet', 100000.0);
        $res30->assertViewHas('transaksi', 3);

        // Uji filter custom: hanya ambil rentang 6 hari lalu s/d 4 hari lalu (hanya TRX-5DAYS)
        $resCustom = $this->actingAs($this->admin)->get(route('admin.dashboard', [
            'periode'    => 'custom',
            'start_date' => $today->copy()->subDays(6)->format('Y-m-d'),
            'end_date'   => $today->copy()->subDays(4)->format('Y-m-d'),
        ]));
        $resCustom->assertStatus(200);
        $resCustom->assertViewHas('omzet', 30000.0);
        $resCustom->assertViewHas('transaksi', 1);
    }

    /**
     * 4. Perbandingan dengan periode pembanding dan persentase perubahan
     */
    public function test_perbandingan_periode_sebelumnya(): void
    {
        $today = Carbon::today();

        // Kemarin: Omzet 100.000, 2 transaksi
        Pesanan::create([
            'kode_pesanan' => 'TRX-KEMARIN',
            'id_pengguna'  => $this->kasir->id,
            'total_harga'  => 100000,
            'metode_bayar' => 'tunai',
            'status'       => 'selesai',
            'tgl_pesanan'  => $today->copy()->subDay()->setHour(11),
        ]);

        // Hari ini: Omzet 150.000 (+50%)
        Pesanan::create([
            'kode_pesanan' => 'TRX-HARIINI',
            'id_pengguna'  => $this->kasir->id,
            'total_harga'  => 150000,
            'metode_bayar' => 'tunai',
            'status'       => 'selesai',
            'tgl_pesanan'  => $today->copy()->setHour(11),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard', ['periode' => 'today']));
        $response->assertStatus(200);
        $response->assertViewHas('omzet', 150000.0);
        $response->assertViewHas('prevOmzet', 100000.0);
        $response->assertViewHas('diffOmzetPersen', 50.0); // +50%
    }

    /**
     * 5. Agregasi metode pembayaran dan produk terlaris
     */
    public function test_metode_pembayaran_dan_produk_terlaris(): void
    {
        $today = Carbon::today();

        $p1 = Pesanan::create([
            'kode_pesanan' => 'TRX-TUNAI',
            'id_pengguna'  => $this->kasir->id,
            'total_harga'  => 36000,
            'metode_bayar' => 'tunai',
            'status'       => 'selesai',
            'tgl_pesanan'  => $today->copy()->setHour(9),
        ]);
        ItemPesanan::create([
            'id_pesanan'   => $p1->id,
            'id_produk'    => $this->kopiA->id,
            'jumlah'       => 2,
            'harga_satuan' => 18000,
            'subtotal'     => 36000,
        ]);

        $p2 = Pesanan::create([
            'kode_pesanan' => 'TRX-QRIS',
            'id_pengguna'  => $this->kasir->id,
            'total_harga'  => 15000,
            'metode_bayar' => 'qris',
            'status'       => 'selesai',
            'tgl_pesanan'  => $today->copy()->setHour(14),
        ]);
        ItemPesanan::create([
            'id_pesanan'   => $p2->id,
            'id_produk'    => $this->kopiB->id,
            'jumlah'       => 1,
            'harga_satuan' => 15000,
            'subtotal'     => 15000,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard', ['periode' => 'today']));
        $response->assertStatus(200);

        // Payment Summary
        $payment = $response->viewData('paymentSummary');
        $this->assertEquals(36000, $payment['tunai']['omzet']);
        $this->assertEquals(15000, $payment['qris']['omzet']);
        $this->assertEquals(0, $payment['transfer']['omzet']);

        // Top Products: Kopi A harus peringkat 1 dengan 2 unit
        $topProducts = $response->viewData('topProducts');
        $this->assertCount(2, $topProducts);
        $this->assertEquals($this->kopiA->id, $topProducts->first()->id_produk);
        $this->assertEquals(2, $topProducts->first()->total_unit);
    }

    /**
     * 6. Peringatan stok mendeteksi produk dengan stok <= stok_minimum
     */
    public function test_peringatan_stok_minimum(): void
    {
        // Kopi B stok = 3, stok_minimum = 5 (harus muncul di peringatan)
        // Kopi A stok = 20, stok_minimum = 5 (tidak muncul di peringatan)
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $stokPeringatan = $response->viewData('stokPeringatan');
        $this->assertTrue($stokPeringatan->contains('id', $this->kopiB->id));
        $this->assertFalse($stokPeringatan->contains('id', $this->kopiA->id));

        $response->assertSee('Americano Ice');
        $response->assertSee('Menipis');
    }

    /**
     * 7. Analitik shift menampilkan status sesi dan penjualan shift
     */
    public function test_analitik_shift(): void
    {
        $today = Carbon::today();

        // Buat shift aktif
        $shiftAktif = ShiftKasir::create([
            'id_pengguna'        => $this->kasir->id,
            'nama_shift'         => 'pagi',
            'tgl_shift'          => $today->format('Y-m-d'),
            'jam_mulai'          => '07:00:00',
            'waktu_mulai'        => $today->copy()->setHour(7),
            'modal_awal'         => 100000,
            'status'             => 'aktif',
            'status_pemeriksaan' => 'belum_diperiksa',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertViewHas('shiftAktifCount', 1);
    }
}
