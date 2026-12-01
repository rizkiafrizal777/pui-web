<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Auth Routes
Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Protected Routes (Butuh Login)
Route::middleware('auth')->group(function () {
    
    // Pengaturan Akun (Untuk semua role)
    Route::get('/pengaturan', [App\Http\Controllers\PengaturanController::class, 'index'])->name('pengaturan.index');
    Route::post('/pengaturan', [App\Http\Controllers\PengaturanController::class, 'update'])->name('pengaturan.update');
    
    // Route Khusus Admin
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('admin.dashboard');
        
        // Manajemen Produk
        Route::resource('/produk', App\Http\Controllers\ProdukController::class)->names('produk');
        Route::patch('/produk/{id}/toggle', [App\Http\Controllers\ProdukController::class, 'toggle'])->name('produk.toggle');

        // Manajemen Kategori
        Route::resource('/kategori', App\Http\Controllers\KategoriController::class)->names('kategori');

        // Manajemen Stok
        Route::get('/stok', [App\Http\Controllers\StokController::class, 'index'])->name('stok.index');
        Route::post('/stok/{id}/tambah', [App\Http\Controllers\StokController::class, 'tambah'])->name('stok.tambah');
        Route::post('/stok/{id}/set', [App\Http\Controllers\StokController::class, 'set'])->name('stok.set');

        // Laporan Penjualan
        Route::get('/laporan', [App\Http\Controllers\LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export', [App\Http\Controllers\LaporanController::class, 'export'])->name('laporan.export');

        // Manajemen Shift Kasir
        Route::get('/shift', [\App\Http\Controllers\ShiftAdminController::class, 'index'])->name('admin.shift');
        Route::get('/shift/{id}', [\App\Http\Controllers\ShiftAdminController::class, 'show'])->name('admin.shift.show');
        Route::post('/shift/{id}/periksa', [\App\Http\Controllers\ShiftAdminController::class, 'periksa'])->name('admin.shift.periksa');
        Route::post('/shift/{id}/force-close', [\App\Http\Controllers\ShiftAdminController::class, 'forceClose'])->name('admin.shift.forceClose');

        // Manajemen Jadwal & Jenis Shift
        Route::get('/shift-jadwal', [\App\Http\Controllers\ShiftAdminController::class, 'jadwalIndex'])->name('admin.shift.jadwal');
        Route::post('/shift-jadwal', [\App\Http\Controllers\ShiftAdminController::class, 'jadwalStore'])->name('admin.shift.jadwal.store');
        Route::put('/shift-jadwal/{id}', [\App\Http\Controllers\ShiftAdminController::class, 'jadwalUpdate'])->name('admin.shift.jadwal.update');
        Route::patch('/shift-jadwal/{id}/toggle', [\App\Http\Controllers\ShiftAdminController::class, 'jadwalToggle'])->name('admin.shift.jadwal.toggle');

        // Manajemen Pengguna
        Route::resource('/pengguna', App\Http\Controllers\PenggunaController::class)->names('admin.pengguna');
    });

    // Route Khusus Kasir
    Route::middleware('role:kasir')->group(function () {
        // Halaman Shift Kasir (web-based) — BEBAS diakses tanpa shift aktif
        Route::get('/shift', [\App\Http\Controllers\ShiftKasirController::class, 'index'])->name('kasir.shift');
        Route::post('/shift/mulai', [\App\Http\Controllers\ShiftKasirController::class, 'mulai'])->name('kasir.shift.mulai');
        Route::post('/shift/selesai', [\App\Http\Controllers\ShiftKasirController::class, 'selesai'])->name('kasir.shift.selesai');
        Route::get('/shift/detail/{id}', [\App\Http\Controllers\ShiftKasirController::class, 'show'])->name('kasir.shift.detail');

        // Riwayat Pesanan — BEBAS diakses tanpa shift aktif
        Route::get('/riwayat-pesanan', [App\Http\Controllers\PosController::class, 'riwayat'])->name('kasir.riwayat');

        // Halaman Struk — BEBAS diakses tanpa shift aktif
        Route::get('/struk/{id}', [App\Http\Controllers\PosController::class, 'struk'])->name('pos.struk');

        // ─── Routes yang MEMERLUKAN shift aktif ───────────────────────────────
        Route::middleware('cek.shift')->group(function () {
            // Halaman utama POS — hanya bisa diakses jika shift aktif
            Route::get('/pos', [App\Http\Controllers\PosController::class, 'index'])->name('kasir.pos');

            // Proses checkout AJAX — hanya bisa bayar jika shift aktif
            Route::post('/pos/bayar', [App\Http\Controllers\PosController::class, 'bayar'])->name('pos.bayar');

            // Halaman konfirmasi selesai transaksi
            Route::get('/selesai/{id}', [App\Http\Controllers\PosController::class, 'selesai'])->name('pos.selesai');
        });
    });

});
