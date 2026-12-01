# Ngesis Coffee POS

Aplikasi point of sale untuk operasional kedai kopi. Aplikasi menyediakan panel admin berbasis web, layar kasir, pengelolaan shift dan stok, laporan penjualan, serta API untuk aplikasi kasir mobile.

## Fitur

- **Admin:** dasbor analitik, pengelolaan produk dan kategori, stok minimum, ekspor laporan Excel, pengelolaan pengguna, pemantauan shift, dan pengelolaan jadwal shift.
- **Kasir:** mulai dan tutup shift, mencatat modal awal serta rekonsiliasi kas, memproses pembayaran tunai/QRIS/transfer, melihat riwayat, dan mencetak struk.
- **API mobile:** autentikasi token Sanctum, katalog produk, transaksi, profil, serta pengelolaan shift kasir.

## Teknologi

- PHP `^8.1` dan Laravel `^10`
- MySQL secara default melalui `.env.example` (SQLite dipakai untuk pengujian)
- Blade, Bootstrap 5.3, dan Bootstrap Icons
- Vite 4, Laravel Vite Plugin, dan Axios
- Laravel Sanctum untuk autentikasi API
- Laravel Excel untuk ekspor laporan
- PHPUnit 10 untuk tes

## Persyaratan

- PHP 8.1 atau lebih baru dengan ekstensi Laravel dan driver database yang sesuai, termasuk `pdo_mysql` jika memakai MySQL
- Composer
- Node.js dan npm
- MySQL/MariaDB atau database lain yang dikonfigurasi dan didukung Laravel

## Instalasi lokal

1. Pasang dependensi PHP dan JavaScript:

   ```sh
   composer install
   npm install
   ```

2. Salin `.env.example` menjadi `.env`, lalu sesuaikan `APP_NAME`, `APP_URL`, dan pengaturan `DB_*` dengan lingkungan lokal. Buat database kosong sebelum menjalankan migrasi.

   ```sh
   cp .env.example .env
   ```

   Di PowerShell, gunakan:

   ```powershell
   Copy-Item .env.example .env
   ```

3. Buat application key dan jalankan migrasi beserta data contoh:

   ```sh
   php artisan key:generate
   php artisan migrate --seed
   ```

4. Buat symbolic link untuk foto produk dan bangun aset frontend:

   ```sh
   php artisan storage:link
   npm run build
   ```

5. Jalankan server lokal:

   ```sh
   php artisan serve
   ```

   Buka alamat yang ditampilkan Artisan, biasanya `http://127.0.0.1:8000`.

### Akun data contoh

Seeder membuat akun berikut untuk **pengembangan lokal saja**:

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@ngesis.com` | `admin123` |
| Kasir | `kasir@ngesis.com` | `kasir123` |

Ganti atau hapus kredensial contoh sebelum aplikasi digunakan di lingkungan bersama. Seeder produk saat ini membuat produk dengan stok awal `0`; tambahkan stok melalui panel admin sebelum mencoba transaksi.

## Menjalankan aplikasi saat mengembangkan

Untuk menjalankan Vite dalam mode pengembangan, buka dua terminal dari direktori proyek.

```sh
npm run dev
```

Di terminal kedua:

```sh
php artisan serve
```

## Pengujian

Tes PHPUnit menggunakan SQLite dalam memori sesuai konfigurasi `phpunit.xml`:

```sh
php artisan test
```

## API

API memakai prefix `/api`. Kecuali login, endpoint berikut memerlukan token Sanctum pada header `Authorization: Bearer <token>`.

| Metode | Endpoint | Akses / kegunaan |
|---|---|---|
| `POST` | `/api/login` | Publik; memperoleh token |
| `GET` | `/api/user` | Pengguna terautentikasi |
| `GET` | `/api/produk` | Katalog produk |
| `GET` | `/api/pesanan` | Riwayat pesanan pengguna |
| `GET` | `/api/pesanan/{id}` | Detail pesanan milik pengguna; admin dapat melihat semua |
| `POST` | `/api/pesanan` | Kasir dengan shift aktif; membuat transaksi dan mengurangi stok |
| `GET` | `/api/shift/status` | Status shift kasir |
| `POST` | `/api/shift/mulai` | Memulai shift kasir |
| `POST` | `/api/shift/selesai` | Menutup shift dan mencatat rekonsiliasi kas |
| `GET` | `/api/shift/riwayat` | Riwayat shift kasir |
| `GET` | `/api/shift/detail/{id}` | Detail shift milik kasir |
| `POST` | `/api/logout` | Menghapus token aktif |
| `PUT` | `/api/update-profile` | Memperbarui profil pengguna |

Contoh login:

```sh
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"kasir@ngesis.com","password":"kasir123"}'
```

Contoh payload transaksi tunai:

```json
{
  "items": [
    { "id_produk": 1, "jumlah": 2 }
  ],
  "metode_bayar": "tunai",
  "uang_diterima": 50000,
  "no_meja": "Meja 1"
}
```

Untuk metode `qris` atau `transfer`, kirim nilai `metode_bayar` yang sesuai; `uang_diterima` hanya digunakan untuk pembayaran tunai. Harga, subtotal, dan total dihitung ulang oleh server. Kasir harus memiliki shift aktif untuk membuat transaksi.

## Struktur aplikasi

- `app/Http/Controllers` — controller untuk web dan API
- `app/Models` — model Eloquent
- `app/Services` — logika layanan, termasuk checkout bersama web/API
- `app/Exports` — ekspor laporan Excel
- `database/migrations` — skema database
- `database/seeders` — data contoh untuk pengembangan
- `resources/views` — template Blade
- `resources/css` dan `resources/js` — aset frontend untuk Vite
- `routes/web.php` dan `routes/api.php` — definisi rute
- `tests/Feature` dan `tests/Unit` — tes aplikasi

## Catatan operasional

- Jangan menjalankan `php artisan migrate:fresh` pada database yang berisi data penting; perintah tersebut menghapus seluruh tabel sebelum membuatnya kembali.
- Jangan gunakan akun atau data contoh di produksi. Atur `APP_DEBUG=false`, gunakan kredensial database khusus, dan jangan masukkan `.env` ke version control.
- README ini menjelaskan konfigurasi yang tersedia di repositori. Sesuaikan pengaturan database, penyimpanan file, dan server web dengan lingkungan deployment.
