<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ShiftKasir;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\JenisShift;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ShiftAdminController extends Controller
{
    /**
     * Dashboard monitoring dan riwayat shift kasir di panel Admin.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $today = Carbon::today();

        // ─── A. RINGKASAN MONITORING DASHBOARD ──────────────────────────────────
        $shiftAktifCount = ShiftKasir::where('status', 'aktif')->count();
        $shiftSelesaiHariIniCount = ShiftKasir::whereDate('tgl_shift', $today)
            ->where('status', 'selesai')
            ->count();
        $totalPenjualanHariIni = (float) Pesanan::whereDate('tgl_pesanan', $today)
            ->where('status', 'selesai')
            ->sum('total_harga');

        // Sesi shift dengan selisih kas (kasir mencatat selisih)
        $shiftSelisihCount = ShiftKasir::where('status', 'selesai')
            ->whereNotNull('selisih')
            ->whereRaw('ABS(selisih) > 0.01')
            ->count();

        // Daftar kasir yang sedang bertugas aktif
        $kasirBertugas = Pengguna::where('role', 'kasir')
            ->whereHas('shiftKasir', fn($q) => $q->where('status', 'aktif'))
            ->get();

        // ─── TABEL SHIFT AKTIF (REALTIME) ───────────────────────────────────────
        $shiftAktifList = ShiftKasir::with('pengguna')
            ->where('status', 'aktif')
            ->orderBy('id', 'desc')
            ->get();

        // Hitung metrik live untuk masing-masing shift aktif
        foreach ($shiftAktifList as $sa) {
            $pesananQuery = Pesanan::where('id_shift', $sa->id)->where('status', 'selesai');
            $sa->live_trx = (clone $pesananQuery)->count();
            $sa->live_penjualan = (float) (clone $pesananQuery)->sum('total_harga');
        }

        // ─── C. RIWAYAT SESI SHIFT DENGAN FILTER LENGKAP ────────────────────────
        $queryRiwayat = ShiftKasir::with(['pengguna', 'adminPenutup', 'adminPemeriksa']);

        // Filter rentang tanggal
        $dari = $request->input('dari');
        $sampai = $request->input('sampai');
        if ($dari) {
            $queryRiwayat->whereDate('tgl_shift', '>=', $dari);
        }
        if ($sampai) {
            $queryRiwayat->whereDate('tgl_shift', '<=', $sampai);
        }

        // Filter kasir
        if ($request->filled('id_pengguna')) {
            $queryRiwayat->where('id_pengguna', $request->id_pengguna);
        }

        // Filter jenis shift
        if ($request->filled('nama_shift')) {
            $queryRiwayat->where('nama_shift', strtolower($request->nama_shift));
        }

        // Filter status shift (aktif / selesai)
        if ($request->filled('status')) {
            $queryRiwayat->where('status', $request->status);
        }

        // Filter status pemeriksaan / selisih kas
        if ($request->filled('status_pemeriksaan')) {
            if ($request->status_pemeriksaan === 'ada_selisih') {
                $queryRiwayat->where('status', 'selesai')->whereRaw('ABS(selisih) > 0.01');
            } elseif ($request->status_pemeriksaan === 'perlu_pemeriksaan') {
                $queryRiwayat->where('status', 'selesai')
                    ->where('status_pemeriksaan', 'belum_diperiksa')
                    ->whereRaw('ABS(selisih) > 0.01');
            } else {
                $queryRiwayat->where('status_pemeriksaan', $request->status_pemeriksaan);
            }
        }

        $shiftRiwayat = $queryRiwayat->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Data dropdown filter
        $daftarKasir = Pengguna::where('role', 'kasir')
            ->orderBy('nama', 'asc')
            ->get();

        $jenisShiftList = JenisShift::all();

        return view('admin.shift.index', compact(
            'shiftAktifCount',
            'shiftSelesaiHariIniCount',
            'totalPenjualanHariIni',
            'shiftSelisihCount',
            'kasirBertugas',
            'shiftAktifList',
            'shiftRiwayat',
            'daftarKasir',
            'jenisShiftList',
            'dari',
            'sampai'
        ));
    }

    /**
     * Halaman detail satu sesi shift kasir secara komprehensif.
     * Menampilkan rekonsiliasi kas, ringkasan transaksi, audit trail, serta daftar transaksi terkait.
     *
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function show($id)
    {
        $shift = ShiftKasir::with(['pengguna', 'adminPenutup', 'adminPemeriksa'])->findOrFail($id);

        // Ambil transaksi yang terhubung dengan sesi shift ini
        $pesananQuery = Pesanan::where('id_shift', $shift->id);

        // Ringkasan transaksi berhasil
        $trxBerhasilQuery = (clone $pesananQuery)->where('status', 'selesai');
        $jumlahBerhasil = (clone $trxBerhasilQuery)->count();
        $totalBerhasil  = (float) (clone $trxBerhasilQuery)->sum('total_harga');

        // Ringkasan transaksi dibatalkan (tidak dihitung sebagai penjualan)
        $trxBatalQuery = (clone $pesananQuery)->where('status', 'batal');
        $jumlahBatal = (clone $trxBatalQuery)->count();
        $totalBatal  = (float) (clone $trxBatalQuery)->sum('total_harga');

        // Rincian metode pembayaran (hanya transaksi selesai)
        $penjualanTunai    = (float) (clone $trxBerhasilQuery)->where('metode_bayar', 'tunai')->sum('total_harga');
        $penjualanQris     = (float) (clone $trxBerhasilQuery)->where('metode_bayar', 'qris')->sum('total_harga');
        $penjualanTransfer = (float) (clone $trxBerhasilQuery)->where('metode_bayar', 'transfer')->sum('total_harga');

        // Daftar pesanan dengan paginasi
        $daftarPesanan = Pesanan::with(['itemPesanan.produk'])
            ->where('id_shift', $shift->id)
            ->orderBy('tgl_pesanan', 'desc')
            ->paginate(15);

        return view('admin.shift.detail', compact(
            'shift',
            'jumlahBerhasil',
            'totalBerhasil',
            'jumlahBatal',
            'totalBatal',
            'penjualanTunai',
            'penjualanQris',
            'penjualanTransfer',
            'daftarPesanan'
        ));
    }

    /**
     * Pemeriksaan penutupan shift oleh admin.
     * Admin menandai shift sebagai 'sudah_diperiksa' dan dapat memberikan catatan audit.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function periksa(Request $request, $id)
    {
        $request->validate([
            'catatan_admin' => 'nullable|string|max:1000',
        ]);

        $shift = ShiftKasir::findOrFail($id);

        if ($shift->status !== 'selesai') {
            return redirect()->back()->with('error', 'Hanya sesi shift yang sudah selesai yang dapat diperiksa oleh admin.');
        }

        $shift->update([
            'status_pemeriksaan' => 'sudah_diperiksa',
            'catatan_admin'      => $request->catatan_admin,
            'diperiksa_oleh'     => Auth::id(),
            'waktu_diperiksa'    => Carbon::now(),
        ]);

        return redirect()->back()->with('success', 'Sesi shift #' . $shift->id . ' telah berhasil diperiksa dan diverifikasi.');
    }

    /**
     * Force close shift kasir yang aktif oleh admin.
     * Mencatat alasan, ID admin penutup, waktu aktual, dan audit trail lengkap.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function forceClose(Request $request, $id)
    {
        $request->validate([
            'alasan_force_close' => 'required|string|max:500',
        ], [
            'alasan_force_close.required' => 'Alasan force close wajib diisi.',
        ]);

        try {
            DB::beginTransaction();

            $shift = ShiftKasir::with('pengguna')->lockForUpdate()->findOrFail($id);

            if ($shift->status !== 'aktif') {
                DB::rollBack();
                return redirect()->back()->with('error', 'Sesi shift ini sudah berstatus selesai.');
            }

            // Hitung penjualan aktual dari pesanan selesai
            $pesananQuery = Pesanan::where('id_shift', $shift->id)->where('status', 'selesai');
            $jumlahTransaksi  = (clone $pesananQuery)->count();
            $totalPenjualan   = (float) (clone $pesananQuery)->sum('total_harga');
            $totalTunai       = (float) (clone $pesananQuery)->where('metode_bayar', 'tunai')->sum('total_harga');
            $totalQris        = (float) (clone $pesananQuery)->where('metode_bayar', 'qris')->sum('total_harga');
            $totalTransfer    = (float) (clone $pesananQuery)->where('metode_bayar', 'transfer')->sum('total_harga');
            $pengeluaranTunai = (float) ($shift->total_pengeluaran ?? 0);
            $kasSeharusnya    = (float) $shift->modal_awal + $totalTunai - $pengeluaranTunai;

            $now = Carbon::now();

            $shift->update([
                'jam_selesai'        => $now->format('H:i:s'),
                'waktu_selesai'      => $now,
                'total_penjualan'    => $totalPenjualan,
                'total_tunai'        => $totalTunai,
                'total_qris'         => $totalQris,
                'total_transfer'     => $totalTransfer,
                'total_pengeluaran'  => $pengeluaranTunai,
                'jumlah_transaksi'   => $jumlahTransaksi,
                'kas_seharusnya'     => $kasSeharusnya,
                'kas_aktual'         => $kasSeharusnya,
                'selisih'            => 0,
                'catatan'            => ($shift->catatan ? $shift->catatan . "\n" : '') . '[FORCE CLOSE OLEH ADMIN ' . Auth::user()->nama . ']: ' . $request->alasan_force_close,
                'ditutup_oleh'       => Auth::id(),
                'alasan_force_close' => $request->alasan_force_close,
                'is_force_close'     => true,
                'status'             => 'selesai',
            ]);

            DB::commit();

            return redirect()->back()->with('success', 'Shift kasir ' . ($shift->pengguna->nama ?? '') . ' berhasil ditutup paksa (force close) oleh Admin.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal melakukan force close: ' . $e->getMessage());
        }
    }

    // ─── B. MANAJEMEN JADWAL & JENIS SHIFT ──────────────────────────────────────

    /**
     * Halaman manajemen jadwal & jenis shift.
     */
    public function jadwalIndex()
    {
        $jadwalList = JenisShift::orderBy('id', 'asc')->get();
        return view('admin.shift.jadwal', compact('jadwalList'));
    }

    /**
     * Menyimpan jenis shift baru.
     */
    public function jadwalStore(Request $request)
    {
        $request->validate([
            'nama_shift'  => 'required|string|max:50|unique:jenis_shift,nama_shift',
            'jam_mulai'   => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i',
            'keterangan'  => 'nullable|string|max:255',
        ], [
            'nama_shift.required' => 'Nama shift wajib diisi.',
            'nama_shift.unique'   => 'Nama shift sudah terdaftar.',
            'jam_mulai.required'  => 'Jam mulai wajib diisi (HH:MM).',
            'jam_selesai.required'=> 'Jam selesai wajib diisi (HH:MM).',
        ]);

        JenisShift::create([
            'nama_shift'  => strtolower(trim($request->nama_shift)),
            'jam_mulai'   => $request->jam_mulai . ':00',
            'jam_selesai' => $request->jam_selesai . ':00',
            'is_aktif'    => $request->has('is_aktif'),
            'keterangan'  => $request->keterangan,
        ]);

        return redirect()->route('admin.shift.jadwal')->with('success', 'Jenis shift baru berhasil ditambahkan.');
    }

    /**
     * Mengupdate jenis shift.
     */
    public function jadwalUpdate(Request $request, $id)
    {
        $jadwal = JenisShift::findOrFail($id);

        $request->validate([
            'nama_shift'  => 'required|string|max:50|unique:jenis_shift,nama_shift,' . $jadwal->id,
            'jam_mulai'   => 'required',
            'jam_selesai' => 'required',
            'keterangan'  => 'nullable|string|max:255',
        ]);

        $jamMulai = strlen($request->jam_mulai) === 5 ? $request->jam_mulai . ':00' : $request->jam_mulai;
        $jamSelesai = strlen($request->jam_selesai) === 5 ? $request->jam_selesai . ':00' : $request->jam_selesai;

        $jadwal->update([
            'nama_shift'  => strtolower(trim($request->nama_shift)),
            'jam_mulai'   => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'is_aktif'    => $request->has('is_aktif'),
            'keterangan'  => $request->keterangan,
        ]);

        return redirect()->route('admin.shift.jadwal')->with('success', 'Jadwal shift berhasil diperbarui.');
    }

    /**
     * Mengubah status aktif / nonaktif jadwal shift.
     */
    public function jadwalToggle($id)
    {
        $jadwal = JenisShift::findOrFail($id);
        $jadwal->update([
            'is_aktif' => !$jadwal->is_aktif,
        ]);

        $statusText = $jadwal->is_aktif ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->route('admin.shift.jadwal')->with('success', "Jenis shift {$jadwal->nama_shift} berhasil {$statusText}.");
    }
}
