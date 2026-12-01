<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ShiftKasir;
use App\Models\Pesanan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ShiftKasirController extends Controller
{
    /**
     * Halaman utama shift kasir:
     * - Jika ada shift aktif → tampilkan dashboard shift, ringkasan transaksi live, tombol POS & Akhiri Shift
     * - Jika belum ada shift → tampilkan form Mulai Shift beserta input modal awal
     * - Menampilkan riwayat shift kasir yang bersangkutan
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $userId = Auth::id();

        // Cari shift aktif kasir (tidak dibatasi whereDate agar shift malam yang melintasi tengah malam tetap terbaca)
        $shiftAktif = ShiftKasir::where('id_pengguna', $userId)
            ->where('status', 'aktif')
            ->first();

        $ringkasan = null;
        $kasSeharusnya = 0;

        if ($shiftAktif) {
            // Hitung ringkasan transaksi live untuk sesi shift aktif saat ini (hanya status 'selesai')
            $pesananQuery = Pesanan::where('id_shift', $shiftAktif->id)
                ->where('status', 'selesai');

            $ringkasan = [
                'jumlah_transaksi'   => (clone $pesananQuery)->count(),
                'total_penjualan'    => (float) (clone $pesananQuery)->sum('total_harga'),
                'penjualan_tunai'    => (float) (clone $pesananQuery)->where('metode_bayar', 'tunai')->sum('total_harga'),
                'penjualan_qris'     => (float) (clone $pesananQuery)->where('metode_bayar', 'qris')->sum('total_harga'),
                'penjualan_transfer' => (float) (clone $pesananQuery)->where('metode_bayar', 'transfer')->sum('total_harga'),
            ];

            // Kas seharusnya = modal awal + penjualan tunai - pengeluaran tunai
            $kasSeharusnya = (float) $shiftAktif->modal_awal + $ringkasan['penjualan_tunai'] - (float) ($shiftAktif->total_pengeluaran ?? 0);
        }

        // Ambil riwayat shift kasir ini (hanya milik kasir yang sedang login)
        $riwayatShift = ShiftKasir::where('id_pengguna', $userId)
            ->orderBy('id', 'desc')
            ->paginate(10);

        return view('pos.shift', compact('shiftAktif', 'ringkasan', 'kasSeharusnya', 'riwayatShift'));
    }

    /**
     * Proses memulai shift baru:
     * - Kasir memilih jenis shift dan memasukkan modal awal uang tunai
     * - Server mencatat ID kasir, jenis shift, timestamp aktual, modal awal, dan status aktif
     * - Validasi race condition dan cegah kasir membuka lebih dari 1 shift aktif
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function mulai(Request $request)
    {
        // Bersihkan formatting pemisah ribuan dari modal_awal jika ada (contoh: 100.000 -> 100000)
        if ($request->has('modal_awal')) {
            $modalClean = str_replace(['.', ','], '', (string) $request->modal_awal);
            $request->merge(['modal_awal' => $modalClean]);
        }

        $request->validate([
            'nama_shift' => 'required|in:pagi,sore,malam',
            'modal_awal' => 'required|numeric|min:0',
        ], [
            'nama_shift.required' => 'Pilih jenis shift terlebih dahulu.',
            'nama_shift.in'       => 'Pilihan shift tidak valid.',
            'modal_awal.required' => 'Modal awal uang tunai wajib diisi.',
            'modal_awal.numeric'  => 'Modal awal harus berupa angka valid.',
            'modal_awal.min'      => 'Modal awal tidak boleh bernilai negatif.',
        ]);

        $userId = Auth::id();

        try {
            DB::beginTransaction();

            // Cek apakah kasir sudah memiliki shift yang masih aktif dengan lock untuk cegah double submit
            $shiftAktif = ShiftKasir::where('id_pengguna', $userId)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->first();

            if ($shiftAktif) {
                DB::rollBack();
                return redirect()->route('kasir.shift')
                    ->with('error', 'Anda masih memiliki shift aktif yang belum ditutup!');
            }

            $now = Carbon::now();

            // Buat shift baru dengan timestamp aktual server
            $shift = ShiftKasir::create([
                'id_pengguna'    => $userId,
                'nama_shift'     => $request->nama_shift,
                'tgl_shift'      => $now->toDateString(),
                'jam_mulai'      => $now->format('H:i:s'),
                'waktu_mulai'    => $now,
                'modal_awal'     => $request->modal_awal,
                'status'         => 'aktif',
            ]);

            DB::commit();

            return redirect()->route('kasir.shift')
                ->with('success', 'Shift ' . ucfirst($request->nama_shift) . ' berhasil dimulai dengan modal awal Rp ' . number_format($request->modal_awal, 0, ',', '.') . '. Selamat bekerja!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('kasir.shift')
                ->with('error', 'Gagal memulai shift: ' . $e->getMessage());
        }
    }

    /**
     * Proses mengakhiri shift dan rekonsiliasi kas:
     * - Menghitung total penjualan, tunai, QRIS, transfer dari transaksi 'selesai'
     * - Menghitung kas seharusnya = modal awal + penjualan tunai - pengeluaran tunai
     * - Menghitung selisih kas = kas aktual - kas seharusnya
     * - Wajib mengisi catatan jika selisih != 0
     * - Mengunci sesi shift menjadi 'selesai' secara permanen
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function selesai(Request $request)
    {
        // Bersihkan formatting pemisah ribuan dari input kas_aktual dan pengeluaran_tunai
        if ($request->has('kas_aktual')) {
            $kasClean = str_replace(['.', ','], '', (string) $request->kas_aktual);
            $request->merge(['kas_aktual' => $kasClean]);
        }
        if ($request->has('pengeluaran_tunai')) {
            $pengeluaranClean = str_replace(['.', ','], '', (string) $request->pengeluaran_tunai);
            $request->merge(['pengeluaran_tunai' => $pengeluaranClean]);
        }

        $request->validate([
            'kas_aktual'        => 'required|numeric|min:0',
            'pengeluaran_tunai' => 'nullable|numeric|min:0',
            'catatan'           => 'nullable|string|max:1000',
        ], [
            'kas_aktual.required'        => 'Kas fisik aktual di laci wajib diisi.',
            'kas_aktual.numeric'         => 'Kas aktual harus berupa angka valid.',
            'kas_aktual.min'             => 'Kas aktual tidak boleh negatif.',
            'pengeluaran_tunai.numeric'  => 'Pengeluaran tunai harus berupa angka valid.',
            'pengeluaran_tunai.min'      => 'Pengeluaran tunai tidak boleh negatif.',
        ]);

        $userId = Auth::id();

        try {
            DB::beginTransaction();

            // Cari shift aktif kasir dengan lock for update
            $shift = ShiftKasir::where('id_pengguna', $userId)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->first();

            if (!$shift) {
                DB::rollBack();
                return redirect()->route('kasir.shift')
                    ->with('error', 'Tidak ada shift aktif yang dapat diselesaikan.');
            }

            // Hitung ringkasan transaksi aktual dari database (hanya transaksi selesai pada shift ini)
            $pesananQuery = Pesanan::where('id_shift', $shift->id)
                ->where('status', 'selesai');

            $jumlahTransaksi  = (clone $pesananQuery)->count();
            $totalPenjualan   = (float) (clone $pesananQuery)->sum('total_harga');
            $totalTunai       = (float) (clone $pesananQuery)->where('metode_bayar', 'tunai')->sum('total_harga');
            $totalQris        = (float) (clone $pesananQuery)->where('metode_bayar', 'qris')->sum('total_harga');
            $totalTransfer    = (float) (clone $pesananQuery)->where('metode_bayar', 'transfer')->sum('total_harga');

            $pengeluaranTunai = (float) ($request->pengeluaran_tunai ?? 0);
            $modalAwal        = (float) $shift->modal_awal;

            // Kas seharusnya = modal awal + penjualan tunai - pengeluaran tunai
            $kasSeharusnya    = $modalAwal + $totalTunai - $pengeluaranTunai;
            $kasAktual        = (float) $request->kas_aktual;
            $selisih          = $kasAktual - $kasSeharusnya;

            // Jika ada selisih kas (positif maupun negatif), catatan WAJIB diisi
            if (abs($selisih) > 0.01 && empty(trim($request->catatan ?? ''))) {
                DB::rollBack();
                $ketSelisih = $selisih > 0 ? 'lebih Rp ' . number_format($selisih, 0, ',', '.') : 'kurang Rp ' . number_format(abs($selisih), 0, ',', '.');
                return redirect()->back()
                    ->withInput()
                    ->with('error', "Terjadi selisih kas ({$ketSelisih}). Kasir wajib mengisi catatan penjelasan alasan selisih!");
            }

            $now = Carbon::now();

            // Simpan rekonsiliasi kas dan ubah status shift menjadi 'selesai'
            $shift->update([
                'jam_selesai'       => $now->format('H:i:s'),
                'waktu_selesai'     => $now,
                'total_penjualan'   => $totalPenjualan,
                'total_tunai'       => $totalTunai,
                'total_qris'        => $totalQris,
                'total_transfer'    => $totalTransfer,
                'total_pengeluaran' => $pengeluaranTunai,
                'jumlah_transaksi'  => $jumlahTransaksi,
                'kas_seharusnya'    => $kasSeharusnya,
                'kas_aktual'        => $kasAktual,
                'selisih'           => $selisih,
                'catatan'           => $request->catatan,
                'status'            => 'selesai',
            ]);

            DB::commit();

            return redirect()->route('kasir.shift')
                ->with('success', 'Shift ' . ucfirst($shift->nama_shift) . ' berhasil diselesaikan. Rekonsiliasi kas telah dicatat dengan sukses.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('kasir.shift')
                ->with('error', 'Gagal mengakhiri shift: ' . $e->getMessage());
        }
    }

    /**
     * Detail riwayat sesi shift tertentu milik kasir (Mode Baca Saja).
     * Memastikan kasir hanya bisa melihat sesi miliknya sendiri.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $userId = Auth::id();

        $shift = ShiftKasir::with(['pengguna', 'adminPenutup'])
            ->where('id_pengguna', $userId)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => [
                'id'                => $shift->id,
                'nama_shift'        => $shift->nama_shift,
                'tgl_shift'         => Carbon::parse($shift->tgl_shift)->translatedFormat('d F Y'),
                'jam_mulai'         => $shift->jam_mulai ? Carbon::parse($shift->jam_mulai)->format('H:i') : '-',
                'jam_selesai'       => $shift->jam_selesai ? Carbon::parse($shift->jam_selesai)->format('H:i') : '-',
                'waktu_mulai'       => $shift->waktu_mulai ? $shift->waktu_mulai->format('d/m/Y H:i:s') : '-',
                'waktu_selesai'     => $shift->waktu_selesai ? $shift->waktu_selesai->format('d/m/Y H:i:s') : '-',
                'durasi'            => $shift->durasi,
                'status'            => $shift->status,
                'modal_awal'        => (float) $shift->modal_awal,
                'modal_awal_format' => 'Rp ' . number_format($shift->modal_awal, 0, ',', '.'),
                'total_penjualan'   => (float) $shift->total_penjualan,
                'total_penjualan_format' => 'Rp ' . number_format($shift->total_penjualan, 0, ',', '.'),
                'total_tunai'       => (float) $shift->total_tunai,
                'total_tunai_format'=> 'Rp ' . number_format($shift->total_tunai, 0, ',', '.'),
                'total_qris'        => (float) $shift->total_qris,
                'total_qris_format' => 'Rp ' . number_format($shift->total_qris, 0, ',', '.'),
                'total_transfer'    => (float) $shift->total_transfer,
                'total_transfer_format' => 'Rp ' . number_format($shift->total_transfer, 0, ',', '.'),
                'total_pengeluaran' => (float) $shift->total_pengeluaran,
                'total_pengeluaran_format' => 'Rp ' . number_format($shift->total_pengeluaran, 0, ',', '.'),
                'jumlah_transaksi'  => (int) $shift->jumlah_transaksi,
                'kas_seharusnya'    => (float) $shift->kas_seharusnya,
                'kas_seharusnya_format' => 'Rp ' . number_format($shift->kas_seharusnya, 0, ',', '.'),
                'kas_aktual'        => (float) $shift->kas_aktual,
                'kas_aktual_format' => $shift->kas_aktual !== null ? 'Rp ' . number_format($shift->kas_aktual, 0, ',', '.') : '-',
                'selisih'           => (float) $shift->selisih,
                'selisih_format'    => $shift->selisih !== null ? 'Rp ' . number_format($shift->selisih, 0, ',', '.') : '-',
                'catatan'           => $shift->catatan ?? '-',
                'is_force_close'    => (bool) $shift->is_force_close,
                'alasan_force_close'=> $shift->alasan_force_close,
                'admin_penutup'     => $shift->adminPenutup?->nama,
            ]
        ]);
    }
}
