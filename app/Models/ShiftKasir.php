<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShiftKasir extends Model
{
    use HasFactory;

    /**
     * Nama tabel terkait dalam database.
     *
     * @var string
     */
    protected $table = 'shift_kasir';

    /**
     * Atribut yang dapat diisi secara massal (mass assignment).
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_pengguna',
        'nama_shift',
        'tgl_shift',
        'jam_mulai',
        'jam_selesai',
        'waktu_mulai',
        'waktu_selesai',
        'status',
        'modal_awal',
        'total_penjualan',
        'total_tunai',
        'total_qris',
        'total_transfer',
        'total_pengeluaran',
        'jumlah_transaksi',
        'kas_seharusnya',
        'kas_aktual',
        'selisih',
        'catatan',
        'ditutup_oleh',
        'alasan_force_close',
        'is_force_close',
        'status_pemeriksaan',
        'catatan_admin',
        'diperiksa_oleh',
        'waktu_diperiksa',
    ];

    protected $casts = [
        'tgl_shift'         => 'date',
        'waktu_mulai'       => 'datetime',
        'waktu_selesai'     => 'datetime',
        'waktu_diperiksa'   => 'datetime',
        'modal_awal'        => 'decimal:2',
        'total_penjualan'   => 'decimal:2',
        'total_tunai'       => 'decimal:2',
        'total_qris'        => 'decimal:2',
        'total_transfer'    => 'decimal:2',
        'total_pengeluaran' => 'decimal:2',
        'kas_seharusnya'    => 'decimal:2',
        'kas_aktual'        => 'decimal:2',
        'selisih'           => 'decimal:2',
        'jumlah_transaksi'  => 'integer',
        'is_force_close'    => 'boolean',
    ];

    /**
     * Relasi ke model Pengguna (kasir):
     * Setiap shift dimiliki oleh satu pengguna (kasir).
     */
    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }

    /**
     * Relasi ke model Pengguna (admin penutup / force close):
     */
    public function adminPenutup()
    {
        return $this->belongsTo(Pengguna::class, 'ditutup_oleh');
    }

    /**
     * Relasi ke model Pengguna (admin pemeriksa penutupan shift):
     */
    public function adminPemeriksa()
    {
        return $this->belongsTo(Pengguna::class, 'diperiksa_oleh');
    }

    /**
     * Relasi ke model Pesanan:
     * Satu sesi shift menaungi banyak pesanan transaksi.
     */
    public function pesanan()
    {
        return $this->hasMany(Pesanan::class, 'id_shift');
    }

    /**
     * Accessor untuk mendapatkan durasi kerja shift dalam format teks.
     */
    public function getDurasiAttribute()
    {
        if ($this->status === 'aktif' || empty($this->jam_selesai)) {
            return 'Sedang berjalan...';
        }

        if ($this->waktu_mulai && $this->waktu_selesai) {
            $mulai = \Carbon\Carbon::parse($this->waktu_mulai);
            $selesai = \Carbon\Carbon::parse($this->waktu_selesai);
        } else {
            if (empty($this->jam_mulai)) {
                return '-';
            }
            $mulai = \Carbon\Carbon::parse($this->jam_mulai);
            $selesai = \Carbon\Carbon::parse($this->jam_selesai);

            // Jika jam selesai lebih kecil dari jam mulai (shift malam melintasi tengah malam)
            if ($selesai->lessThan($mulai)) {
                $selesai = $selesai->copy()->addDay();
            }
        }

        $totalMenit = $mulai->diffInMinutes($selesai);
        $jam = intdiv($totalMenit, 60);
        $menit = $totalMenit % 60;

        if ($jam > 0 && $menit > 0) {
            return "{$jam} jam {$menit} menit";
        } elseif ($jam > 0) {
            return "{$jam} jam";
        } else {
            return "{$menit} menit";
        }
    }

    /**
     * Accessor untuk mendapatkan durasi shift yang sedang berjalan.
     */
    public function getDurasiBerjalanAttribute()
    {
        if ($this->waktu_mulai) {
            $mulai = \Carbon\Carbon::parse($this->waktu_mulai);
        } else {
            if (empty($this->jam_mulai)) {
                return '-';
            }
            $tgl = $this->tgl_shift ? \Carbon\Carbon::parse($this->tgl_shift)->format('Y-m-d') : \Carbon\Carbon::today()->format('Y-m-d');
            $mulai = \Carbon\Carbon::parse($tgl . ' ' . $this->jam_mulai);
        }

        $totalMenit = abs($mulai->diffInMinutes(\Carbon\Carbon::now()));
        $jam = intdiv($totalMenit, 60);
        $menit = $totalMenit % 60;

        if ($jam > 0 && $menit > 0) {
            return "{$jam} jam {$menit} menit";
        } elseif ($jam > 0) {
            return "{$jam} jam";
        } else {
            return "{$menit} menit";
        }
    }
}
