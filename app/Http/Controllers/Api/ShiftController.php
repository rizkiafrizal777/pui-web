<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ShiftKasir;
use App\Models\Pesanan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ShiftController extends Controller
{
    /**
     * Memeriksa status shift aktif milik kasir yang sedang login.
     * Mengembalikan data shift dan ringkasan transaksi live.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function status(Request $request)
    {
        $userId = Auth::id() ?? $request->user()->id;

        // Cari shift aktif kasir (tidak dibatasi tanggal agar shift malam tetap aktif setelah tengah malam)
        $shiftAktif = ShiftKasir::where('id_pengguna', $userId)
            ->where('status', 'aktif')
            ->first();

        if ($shiftAktif) {
            // Hitung ringkasan transaksi live pada sesi shift ini (hanya transaksi selesai)
            $pesananQuery = Pesanan::where('id_shift', $shiftAktif->id)
                ->where('status', 'selesai');

            $jumlahTransaksi  = (clone $pesananQuery)->count();
            $totalPenjualan   = (float) (clone $pesananQuery)->sum('total_harga');
            $penjualanTunai   = (float) (clone $pesananQuery)->where('metode_bayar', 'tunai')->sum('total_harga');
            $penjualanQris    = (float) (clone $pesananQuery)->where('metode_bayar', 'qris')->sum('total_harga');
            $penjualanTransfer= (float) (clone $pesananQuery)->where('metode_bayar', 'transfer')->sum('total_harga');
            $pengeluaranTunai = (float) ($shiftAktif->total_pengeluaran ?? 0);
            $kasSeharusnya    = (float) $shiftAktif->modal_awal + $penjualanTunai - $pengeluaranTunai;

            return response()->json([
                'shift_aktif' => true,
                'data' => [
                    'id'                 => $shiftAktif->id,
                    'nama_shift'         => $shiftAktif->nama_shift,
                    'tgl_shift'          => $shiftAktif->tgl_shift,
                    'jam_mulai'          => $shiftAktif->jam_mulai,
                    'waktu_mulai'        => $shiftAktif->waktu_mulai,
                    'status'             => $shiftAktif->status,
                    'modal_awal'         => (float) $shiftAktif->modal_awal,
                    'jumlah_transaksi'   => $jumlahTransaksi,
                    'total_penjualan'    => $totalPenjualan,
                    'penjualan_tunai'    => $penjualanTunai,
                    'penjualan_qris'     => $penjualanQris,
                    'penjualan_transfer' => $penjualanTransfer,
                    'pengeluaran_tunai'  => $pengeluaranTunai,
                    'kas_seharusnya'     => $kasSeharusnya,
                ],
            ], 200);
        }

        return response()->json([
            'shift_aktif' => false,
            'data'        => null,
        ], 200);
    }

    /**
     * Memulai shift baru untuk kasir.
     * Kasir memilih jenis shift dan memasukkan modal awal uang tunai.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function mulai(Request $request)
    {
        if ($request->has('modal_awal')) {
            $modalClean = str_replace(['.', ','], '', (string) $request->modal_awal);
            $request->merge(['modal_awal' => $modalClean]);
        }

        $request->validate([
            'nama_shift' => 'required|in:pagi,sore,malam',
            'modal_awal' => 'required|numeric|min:0',
        ], [
            'nama_shift.required' => 'Nama shift wajib diisi.',
            'nama_shift.in'       => 'Pilihan shift hanya boleh: pagi, sore, atau malam.',
            'modal_awal.required' => 'Modal awal wajib diisi.',
            'modal_awal.numeric'  => 'Modal awal harus berupa angka valid.',
            'modal_awal.min'      => 'Modal awal tidak boleh bernilai negatif.',
        ]);

        $userId = Auth::id() ?? $request->user()->id;

        try {
            DB::beginTransaction();

            // Cek apakah kasir sudah memiliki shift yang masih aktif
            $shiftAktif = ShiftKasir::where('id_pengguna', $userId)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->first();

            if ($shiftAktif) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Anda masih memiliki shift aktif yang belum diselesaikan.',
                ], 400);
            }

            $now = Carbon::now();

            $shift = ShiftKasir::create([
                'id_pengguna' => $userId,
                'nama_shift'  => $request->nama_shift,
                'tgl_shift'   => $now->toDateString(),
                'jam_mulai'   => $now->format('H:i:s'),
                'waktu_mulai' => $now,
                'modal_awal'  => $request->modal_awal,
                'status'      => 'aktif',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Shift ' . $shift->nama_shift . ' berhasil dimulai.',
                'data'    => $shift,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memulai shift: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mengakhiri shift aktif kasir dan melakukan rekonsiliasi kas.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function selesai(Request $request)
    {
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
            'kas_aktual.required'        => 'Kas aktual wajib diisi.',
            'kas_aktual.numeric'         => 'Kas aktual harus berupa angka valid.',
            'kas_aktual.min'             => 'Kas aktual tidak boleh negatif.',
            'pengeluaran_tunai.numeric'  => 'Pengeluaran tunai harus berupa angka valid.',
            'pengeluaran_tunai.min'      => 'Pengeluaran tunai tidak boleh negatif.',
        ]);

        $userId = Auth::id() ?? $request->user()->id;

        try {
            DB::beginTransaction();

            $shift = ShiftKasir::where('id_pengguna', $userId)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->first();

            if (!$shift) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada shift aktif yang ditemukan.',
                ], 404);
            }

            // Hitung ringkasan pesanan selesai pada shift ini
            $pesananQuery = Pesanan::where('id_shift', $shift->id)
                ->where('status', 'selesai');

            $jumlahTransaksi  = (clone $pesananQuery)->count();
            $totalPenjualan   = (float) (clone $pesananQuery)->sum('total_harga');
            $totalTunai       = (float) (clone $pesananQuery)->where('metode_bayar', 'tunai')->sum('total_harga');
            $totalQris        = (float) (clone $pesananQuery)->where('metode_bayar', 'qris')->sum('total_harga');
            $totalTransfer    = (float) (clone $pesananQuery)->where('metode_bayar', 'transfer')->sum('total_harga');

            $pengeluaranTunai = (float) ($request->pengeluaran_tunai ?? 0);
            $kasSeharusnya    = (float) $shift->modal_awal + $totalTunai - $pengeluaranTunai;
            $kasAktual        = (float) $request->kas_aktual;
            $selisih          = $kasAktual - $kasSeharusnya;

            if (abs($selisih) > 0.01 && empty(trim($request->catatan ?? ''))) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat selisih kas sebesar Rp ' . number_format($selisih, 0, ',', '.') . '. Catatan penjelasan wajib diisi.',
                ], 422);
            }

            $now = Carbon::now();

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

            return response()->json([
                'success' => true,
                'message' => 'Shift ' . $shift->nama_shift . ' berhasil diselesaikan.',
                'data'    => $shift,
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyelesaikan shift: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mengambil riwayat shift milik kasir yang sedang login.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function riwayat(Request $request)
    {
        $userId = Auth::id() ?? $request->user()->id;

        $riwayat = ShiftKasir::where('id_pengguna', $userId)
            ->orderBy('id', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'message' => 'Riwayat shift kasir berhasil diambil.',
            'data'    => $riwayat,
        ], 200);
    }

    /**
     * Detail satu shift (read-only) untuk kasir yang bersangkutan.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, $id)
    {
        $userId = Auth::id() ?? $request->user()->id;

        $shift = ShiftKasir::where('id_pengguna', $userId)
            ->with(['pesanan' => function($q) {
                $q->where('status', 'selesai')->orderBy('tgl_pesanan', 'desc');
            }])
            ->find($id);

        if (!$shift) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi shift tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail sesi shift berhasil diambil.',
            'data'    => $shift,
        ], 200);
    }
}
