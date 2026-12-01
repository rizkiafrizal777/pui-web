<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pesanan;
use App\Models\ItemPesanan;
use App\Models\Produk;
use App\Models\ShiftKasir;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Tampilkan Dashboard Analitik Admin dengan filter periode global.
     */
    public function index(Request $request)
    {
        // 1. Filter Periode Global
        $periode = $request->input('periode', 'today');
        $customStart = $request->input('start_date');
        $customEnd = $request->input('end_date');

        $now = Carbon::now();

        switch ($periode) {
            case '7_days':
                $start = Carbon::today()->subDays(6)->startOfDay();
                $end   = Carbon::today()->endOfDay();
                $labelPeriode = '7 Hari Terakhir';
                break;

            case '30_days':
                $start = Carbon::today()->subDays(29)->startOfDay();
                $end   = Carbon::today()->endOfDay();
                $labelPeriode = '30 Hari Terakhir';
                break;

            case 'this_month':
                $start = Carbon::now()->startOfMonth()->startOfDay();
                $end   = Carbon::now()->endOfMonth()->endOfDay();
                $labelPeriode = 'Bulan Ini (' . $now->translatedFormat('F Y') . ')';
                break;

            case 'custom':
                if ($customStart && $customEnd) {
                    $start = Carbon::parse($customStart)->startOfDay();
                    $end   = Carbon::parse($customEnd)->endOfDay();
                    // Jika terbalik, sesuaikan
                    if ($start->greaterThan($end)) {
                        $temp = $start;
                        $start = $end->copy()->startOfDay();
                        $end = $temp->copy()->endOfDay();
                    }
                } else {
                    $start = Carbon::today()->startOfDay();
                    $end   = Carbon::today()->endOfDay();
                }
                $labelPeriode = $start->format('d/m/Y') . ' - ' . $end->format('d/m/Y');
                break;

            case 'today':
            default:
                $periode = 'today';
                $start = Carbon::today()->startOfDay();
                $end   = Carbon::today()->endOfDay();
                $labelPeriode = 'Hari Ini (' . $now->translatedFormat('d F Y') . ')';
                break;
        }

        // Tentukan durasi dalam hari untuk periode pembanding
        $durasiHari = max(1, $start->diffInDays($end) + 1);
        $prevStart = $start->copy()->subDays($durasiHari)->startOfDay();
        $prevEnd = $start->copy()->subSecond();

        $labelPembanding = ($periode === 'today') 
            ? 'vs Kemarin' 
            : 'vs ' . $durasiHari . ' Hari Sebelumnya';

        // 2. Query KPI Cards (Periode Sekarang vs Periode Pembanding)
        // A. Omzet (Total Penjualan Selesai)
        $omzet = (float) Pesanan::whereBetween('tgl_pesanan', [$start, $end])
            ->where('status', 'selesai')
            ->sum('total_harga');

        $prevOmzet = (float) Pesanan::whereBetween('tgl_pesanan', [$prevStart, $prevEnd])
            ->where('status', 'selesai')
            ->sum('total_harga');

        $diffOmzetPersen = $this->hitungPersentasePerubahan($omzet, $prevOmzet);

        // B. Jumlah Transaksi Berhasil
        $transaksi = Pesanan::whereBetween('tgl_pesanan', [$start, $end])
            ->where('status', 'selesai')
            ->count();

        $prevTransaksi = Pesanan::whereBetween('tgl_pesanan', [$prevStart, $prevEnd])
            ->where('status', 'selesai')
            ->count();

        $diffTransaksiPersen = $this->hitungPersentasePerubahan($transaksi, $prevTransaksi);

        // C. Rata-Rata Nilai Transaksi (AOV)
        $aov = $transaksi > 0 ? ($omzet / $transaksi) : 0;
        $prevAov = $prevTransaksi > 0 ? ($prevOmzet / $prevTransaksi) : 0;
        $diffAovPersen = $this->hitungPersentasePerubahan($aov, $prevAov);

        // D. Jumlah Unit Produk Terjual
        $unitTerjual = (int) ItemPesanan::whereHas('pesanan', function ($q) use ($start, $end) {
            $q->whereBetween('tgl_pesanan', [$start, $end])
              ->where('status', 'selesai');
        })->sum('jumlah');

        $prevUnitTerjual = (int) ItemPesanan::whereHas('pesanan', function ($q) use ($prevStart, $prevEnd) {
            $q->whereBetween('tgl_pesanan', [$prevStart, $prevEnd])
              ->where('status', 'selesai');
        })->sum('jumlah');

        $diffUnitPersen = $this->hitungPersentasePerubahan($unitTerjual, $prevUnitTerjual);

        // 3. Grafik Tren Penjualan & Transaksi
        $chartTrendLabels = [];
        $chartTrendOmzet = [];
        $chartTrendTransaksi = [];

        if ($periode === 'today') {
            // Tampilkan per jam dari 00:00 s/d jam saat ini atau 23:00
            $pesananHariIni = Pesanan::whereBetween('tgl_pesanan', [$start, $end])
                ->where('status', 'selesai')
                ->get();

            $maxHour = ($now->isToday()) ? (int) $now->format('H') : 23;
            for ($h = 0; $h <= max(12, $maxHour); $h++) {
                $hourKey = str_pad($h, 2, '0', STR_PAD_LEFT);
                $chartTrendLabels[] = $hourKey . ':00';

                $trxHour = $pesananHariIni->filter(function ($p) use ($hourKey) {
                    return Carbon::parse($p->tgl_pesanan)->format('H') === $hourKey;
                });

                $chartTrendOmzet[] = (float) $trxHour->sum('total_harga');
                $chartTrendTransaksi[] = $trxHour->count();
            }
        } else {
            // Tampilkan deret tanggal dari $start s/d $end
            $pesananRentang = Pesanan::whereBetween('tgl_pesanan', [$start, $end])
                ->where('status', 'selesai')
                ->get();

            $currDate = $start->copy();
            while ($currDate->lte($end)) {
                $dateKey = $currDate->format('Y-m-d');
                $chartTrendLabels[] = $currDate->format('d M');

                $trxDate = $pesananRentang->filter(function ($p) use ($dateKey) {
                    return Carbon::parse($p->tgl_pesanan)->format('Y-m-d') === $dateKey;
                });

                $chartTrendOmzet[] = (float) $trxDate->sum('total_harga');
                $chartTrendTransaksi[] = $trxDate->count();

                $currDate->addDay();
            }
        }

        // 4. Produk Terlaris (Ranking Berdasarkan Unit & Omzet)
        $topProducts = ItemPesanan::select(
                'id_produk',
                DB::raw('SUM(jumlah) as total_unit'),
                DB::raw('SUM(subtotal) as total_omzet')
            )
            ->whereHas('pesanan', function ($q) use ($start, $end) {
                $q->whereBetween('tgl_pesanan', [$start, $end])
                  ->where('status', 'selesai');
            })
            ->with(['produk.kategori'])
            ->groupBy('id_produk')
            ->orderByDesc('total_unit')
            ->take(10)
            ->get();

        // 5. Metode Pembayaran
        $paymentData = Pesanan::whereBetween('tgl_pesanan', [$start, $end])
            ->where('status', 'selesai')
            ->select('metode_bayar', DB::raw('SUM(total_harga) as total_omzet'), DB::raw('COUNT(*) as total_transaksi'))
            ->groupBy('metode_bayar')
            ->get();

        $paymentSummary = [
            'tunai'    => ['omzet' => 0, 'count' => 0, 'persen' => 0],
            'qris'     => ['omzet' => 0, 'count' => 0, 'persen' => 0],
            'transfer' => ['omzet' => 0, 'count' => 0, 'persen' => 0],
        ];

        foreach ($paymentData as $pd) {
            $metode = strtolower($pd->metode_bayar);
            if (isset($paymentSummary[$metode])) {
                $paymentSummary[$metode]['omzet'] = (float) $pd->total_omzet;
                $paymentSummary[$metode]['count'] = (int) $pd->total_transaksi;
                $paymentSummary[$metode]['persen'] = $omzet > 0 ? round(($pd->total_omzet / $omzet) * 100, 1) : 0;
            }
        }

        // 6. Analitik Shift
        $shiftAktifCount = ShiftKasir::where('status', 'aktif')->count();
        $shiftSelesaiPeriode = ShiftKasir::whereBetween('waktu_mulai', [$start, $end])
            ->where('status', 'selesai')
            ->count();
        $shiftButuhPeriksaCount = ShiftKasir::where('status_pemeriksaan', 'belum_diperiksa')
            ->where('status', '!=', 'aktif')
            ->count();

        // Penjualan antarshift dalam periode terpilih
        $shiftSales = Pesanan::whereBetween('pesanan.tgl_pesanan', [$start, $end])
            ->where('pesanan.status', 'selesai')
            ->join('shift_kasir', 'pesanan.id_shift', '=', 'shift_kasir.id')
            ->select('shift_kasir.nama_shift', DB::raw('SUM(pesanan.total_harga) as omzet'), DB::raw('COUNT(pesanan.id) as transaksi'))
            ->groupBy('shift_kasir.nama_shift')
            ->get();

        $shiftSummary = [
            'pagi'  => ['omzet' => 0, 'transaksi' => 0],
            'sore'  => ['omzet' => 0, 'transaksi' => 0],
            'malam' => ['omzet' => 0, 'transaksi' => 0],
        ];
        foreach ($shiftSales as $ss) {
            $sn = strtolower($ss->nama_shift);
            if (isset($shiftSummary[$sn])) {
                $shiftSummary[$sn]['omzet'] = (float) $ss->omzet;
                $shiftSummary[$sn]['transaksi'] = (int) $ss->transaksi;
            } else {
                $shiftSummary[$sn] = [
                    'omzet' => (float) $ss->omzet,
                    'transaksi' => (int) $ss->transaksi,
                ];
            }
        }

        // 7. Peringatan Stok Produk
        $stokPeringatan = Produk::with('kategori')
            ->where(function ($q) {
                $q->whereColumn('stok', '<=', 'stok_minimum')
                  ->orWhere('stok', '<=', 5);
            })
            ->orderBy('stok', 'asc')
            ->take(8)
            ->get();

        $totalStokKritis = Produk::where('stok', 0)->count();
        $totalStokMenipis = Produk::where('stok', '>', 0)
            ->where(function ($q) {
                $q->whereColumn('stok', '<=', 'stok_minimum')
                  ->orWhere('stok', '<=', 5);
            })->count();

        // 8. Jam Ramai (Peak Hours Analysis)
        $peakHoursData = [];
        for ($i = 0; $i < 24; $i++) {
            $hKey = str_pad($i, 2, '0', STR_PAD_LEFT);
            $peakHoursData[$hKey] = ['transaksi' => 0, 'omzet' => 0];
        }

        $allOrdersInPeriod = Pesanan::whereBetween('tgl_pesanan', [$start, $end])
            ->where('status', 'selesai')
            ->select('tgl_pesanan', 'total_harga')
            ->get();

        foreach ($allOrdersInPeriod as $ord) {
            $hour = Carbon::parse($ord->tgl_pesanan)->format('H');
            if (isset($peakHoursData[$hour])) {
                $peakHoursData[$hour]['transaksi']++;
                $peakHoursData[$hour]['omzet'] += (float) $ord->total_harga;
            }
        }

        // Cari jam tersibuk
        $busiestHour = '00';
        $busiestCount = 0;
        foreach ($peakHoursData as $hr => $d) {
            if ($d['transaksi'] > $busiestCount) {
                $busiestCount = $d['transaksi'];
                $busiestHour = $hr;
            }
        }

        // 9. Pesanan Terbaru
        $pesananTerbaru = Pesanan::with(['pengguna', 'shiftKasir'])
            ->orderBy('tgl_pesanan', 'desc')
            ->take(6)
            ->get();

        return view('admin.dashboard', compact(
            'periode',
            'customStart',
            'customEnd',
            'labelPeriode',
            'labelPembanding',
            'durasiHari',
            'omzet',
            'prevOmzet',
            'diffOmzetPersen',
            'transaksi',
            'prevTransaksi',
            'diffTransaksiPersen',
            'aov',
            'prevAov',
            'diffAovPersen',
            'unitTerjual',
            'prevUnitTerjual',
            'diffUnitPersen',
            'chartTrendLabels',
            'chartTrendOmzet',
            'chartTrendTransaksi',
            'topProducts',
            'paymentSummary',
            'shiftAktifCount',
            'shiftSelesaiPeriode',
            'shiftButuhPeriksaCount',
            'shiftSummary',
            'stokPeringatan',
            'totalStokKritis',
            'totalStokMenipis',
            'peakHoursData',
            'busiestHour',
            'busiestCount',
            'pesananTerbaru'
        ));
    }

    /**
     * Helper perhitungan persentase perubahan dari nilai sebelumnya.
     */
    private function hitungPersentasePerubahan($sekarang, $sebelumnya): float
    {
        if ($sebelumnya == 0) {
            return $sekarang > 0 ? 100.0 : 0.0;
        }

        return round((($sekarang - $sebelumnya) / $sebelumnya) * 100, 1);
    }
}
