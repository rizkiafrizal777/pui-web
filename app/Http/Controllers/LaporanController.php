<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pesanan;
use App\Models\ItemPesanan;
use App\Models\Pengguna;
use App\Models\ShiftKasir;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\LaporanPenjualanExport;

class LaporanController extends Controller
{
    /**
     * Tampilkan halaman laporan penjualan dengan filter tanggal, kasir, jenis shift, dan sesi shift.
     */
    public function index(Request $request)
    {
        // 1. Ambil parameter filter
        $dari = $request->input('dari', Carbon::today()->format('Y-m-d'));
        $sampai = $request->input('sampai', Carbon::today()->format('Y-m-d'));
        $kasirId = $request->kasir_id;
        $namaShift = $request->nama_shift;
        $idShift = $request->id_shift;

        // Ubah jadi objek Carbon untuk query rentang waktu satu hari penuh
        $start = Carbon::parse($dari)->startOfDay();
        $end = Carbon::parse($sampai)->endOfDay();

        // 2. Query data pesanan sesuai filter untuk tabel (dengan paginasi)
        $query = Pesanan::with(['pengguna', 'shiftKasir', 'itemPesanan.produk'])
            ->whereBetween('tgl_pesanan', [$start, $end]);

        // Filter kasir jika dipilih
        if ($kasirId) {
            $query->where('id_pengguna', $kasirId);
        }

        // Filter shift jika dipilih (berdasarkan relasi shift kasir langsung atau fallback riwayat tanggal)
        if ($namaShift) {
            $query->where(function($q) use ($namaShift, $dari, $sampai) {
                $q->whereHas('shiftKasir', function($sq) use ($namaShift) {
                    $sq->where('nama_shift', $namaShift);
                })->orWhere(function($oq) use ($namaShift, $dari, $sampai) {
                    $oq->whereNull('id_shift')
                       ->whereHas('pengguna.shiftKasir', function($psq) use ($namaShift, $dari, $sampai) {
                           $psq->where('nama_shift', $namaShift)
                               ->whereBetween('tgl_shift', [$dari, $sampai]);
                       });
                });
            });
        }

        // Filter sesi shift spesifik
        if ($idShift) {
            $query->where('id_shift', $idShift);
        }

        $pesanans = $query->orderBy('tgl_pesanan', 'desc')->paginate(15);
            
        // Append semua query parameter ke pagination links
        $pesanans->appends([
            'dari' => $dari,
            'sampai' => $sampai,
            'kasir_id' => $kasirId,
            'nama_shift' => $namaShift,
            'id_shift' => $idShift,
        ]);

        // 3. Query untuk Summary Cards (Hanya pesanan berstatus 'selesai')
        $pesananSelesai = Pesanan::whereBetween('tgl_pesanan', [$start, $end])
            ->where('status', 'selesai');

        if ($kasirId) {
            $pesananSelesai->where('id_pengguna', $kasirId);
        }

        if ($namaShift) {
            $pesananSelesai->where(function($q) use ($namaShift, $dari, $sampai) {
                $q->whereHas('shiftKasir', function($sq) use ($namaShift) {
                    $sq->where('nama_shift', $namaShift);
                })->orWhere(function($oq) use ($namaShift, $dari, $sampai) {
                    $oq->whereNull('id_shift')
                       ->whereHas('pengguna.shiftKasir', function($psq) use ($namaShift, $dari, $sampai) {
                           $psq->where('nama_shift', $namaShift)
                               ->whereBetween('tgl_shift', [$dari, $sampai]);
                       });
                });
            });
        }

        if ($idShift) {
            $pesananSelesai->where('id_shift', $idShift);
        }
            
        $totalTransaksi = (clone $pesananSelesai)->count();
        $totalPendapatan = (float) (clone $pesananSelesai)->sum('total_harga');
        
        $rataRata = 0;
        if ($totalTransaksi > 0) {
            $rataRata = $totalPendapatan / $totalTransaksi;
        }

        // Penjualan berdasarkan metode bayar (tunai, QRIS, transfer)
        $penjualanTunai    = (float) (clone $pesananSelesai)->where('metode_bayar', 'tunai')->sum('total_harga');
        $penjualanQris     = (float) (clone $pesananSelesai)->where('metode_bayar', 'qris')->sum('total_harga');
        $penjualanTransfer = (float) (clone $pesananSelesai)->where('metode_bayar', 'transfer')->sum('total_harga');

        // 4. Produk Terlaris di periode & filter tersebut
        $produkTerlarisQuery = ItemPesanan::selectRaw('id_produk, SUM(jumlah) as total')
            ->whereIn('id_pesanan', (clone $pesananSelesai)->select('id'))
            ->groupBy('id_produk')
            ->orderByDesc('total')
            ->with('produk')
            ->first();

        $produkTerlaris = '-';
        if ($produkTerlarisQuery && $produkTerlarisQuery->produk) {
            $produkTerlaris = $produkTerlarisQuery->produk->nama_produk . ' (' . $produkTerlarisQuery->total . ' cup)';
        }

        // 5. Grand Total (dari transaksi selesai sesuai filter)
        $grandTotal = $totalPendapatan;

        // 6. Data Kasir untuk Dropdown & Nama Kasir Aktif
        $kasirs = Pengguna::where('role', 'kasir')->get();
        $namaKasirAktif = $kasirId ? Pengguna::find($kasirId)?->nama : null;

        // 7. Statistik Performa Per Kasir
        $performaKasir = Pengguna::where('role', 'kasir')
            ->withCount(['pesanan as total_transaksi' => fn($q) =>
                $q->whereBetween('tgl_pesanan', [$start, $end])
                  ->where('status', 'selesai')])
            ->withSum(['pesanan as total_pendapatan' => fn($q) =>
                $q->whereBetween('tgl_pesanan', [$start, $end])
                  ->where('status', 'selesai')], 'total_harga')
            ->get()
            ->sortByDesc('total_pendapatan');

        // 8. Penjualan Per Shift
        $penjualanPerShift = ShiftKasir::selectRaw("shift_kasir.nama_shift, COUNT(pesanan.id) as total_transaksi, COALESCE(SUM(pesanan.total_harga), 0) as total_pendapatan")
            ->leftJoin('pesanan', function($join) {
                $join->on('shift_kasir.id', '=', 'pesanan.id_shift')
                     ->where('pesanan.status', '=', 'selesai');
            })
            ->whereBetween('shift_kasir.tgl_shift', [$dari, $sampai]);
        if ($kasirId) {
            $penjualanPerShift->where('shift_kasir.id_pengguna', $kasirId);
        }
        $penjualanPerShift = $penjualanPerShift->groupBy('shift_kasir.nama_shift')->get();

        // 9. Riwayat Selisih Kas pada Periode Terpilih
        $riwayatSelisihKasQuery = ShiftKasir::with('pengguna')
            ->whereBetween('tgl_shift', [$dari, $sampai])
            ->where('status', 'selesai')
            ->whereNotNull('selisih')
            ->whereRaw('ABS(selisih) > 0.01');
        if ($kasirId) {
            $riwayatSelisihKasQuery->where('id_pengguna', $kasirId);
        }
        if ($namaShift) {
            $riwayatSelisihKasQuery->where('nama_shift', $namaShift);
        }
        $riwayatSelisihKas = $riwayatSelisihKasQuery->orderBy('tgl_shift', 'desc')->get();

        // 10. Daftar Sesi Shift untuk Filter Dropdown
        $sesiShiftQuery = ShiftKasir::with('pengguna')
            ->whereBetween('tgl_shift', [$dari, $sampai]);
        if ($kasirId) {
            $sesiShiftQuery->where('id_pengguna', $kasirId);
        }
        if ($namaShift) {
            $sesiShiftQuery->where('nama_shift', $namaShift);
        }
        $daftarSesiShift = $sesiShiftQuery->orderBy('id', 'desc')->get();

        return view('admin.laporan.index', compact(
            'pesanans',
            'dari',
            'sampai',
            'kasirId',
            'namaShift',
            'idShift',
            'kasirs',
            'namaKasirAktif',
            'performaKasir',
            'totalTransaksi',
            'totalPendapatan',
            'rataRata',
            'produkTerlaris',
            'grandTotal',
            'penjualanTunai',
            'penjualanQris',
            'penjualanTransfer',
            'penjualanPerShift',
            'riwayatSelisihKas',
            'daftarSesiShift'
        ));
    }

    /**
     * Export laporan ke file Excel dengan filter yang aktif.
     */
    public function export(Request $request)
    {
        $dari = $request->input('dari', Carbon::today()->format('Y-m-d'));
        $sampai = $request->input('sampai', Carbon::today()->format('Y-m-d'));
        $kasirId = $request->input('kasir_id');
        $namaShift = $request->input('nama_shift');
        $idShift = $request->input('id_shift');

        $namaKasirAktif = $kasirId ? Pengguna::find($kasirId)?->nama : null;

        return Excel::download(
            new LaporanPenjualanExport(
                $dari, $sampai, $kasirId, $namaShift, $idShift
            ),
            'laporan-'
            . ($namaKasirAktif ? Str::slug($namaKasirAktif) : 'semua')
            . ($idShift ? '-shift-' . $idShift : '')
            . '-' . $dari . '-sd-' . $sampai . '.xlsx'
        );
    }
}
