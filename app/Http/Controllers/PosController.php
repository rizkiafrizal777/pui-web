<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produk;
use App\Models\Pesanan;
use App\Models\ShiftKasir;
use App\Exceptions\CheckoutException;
use App\Services\CheckoutService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PosController extends Controller
{
    // Tampilkan halaman utama Kasir (POS)
    public function index()
    {
        // Ambil shift aktif milik kasir
        $shiftAktif = ShiftKasir::where('id_pengguna', Auth::id())
            ->where('status', 'aktif')
            ->first();

        // Ambil semua produk yang tersedia
        $produk = Produk::with('kategori')->where('tersedia', true)->get();
        return view('pos.index', compact('produk', 'shiftAktif'));
    }

    // Proses simpan pesanan dari AJAX
    public function bayar(Request $request)
    {
        $data = $request->validate([
            'items' => 'required|array|min:1|max:100',
            'items.*.id_produk' => 'required|integer|exists:produk,id',
            'items.*.jumlah' => 'required|integer|min:1|max:99',
            'metode_bayar' => 'required|in:tunai,qris,transfer',
            'no_meja' => 'nullable|string|max:100',
            'uang_diterima' => 'nullable|numeric|min:0',
        ]);

        try {
            $pesanan = app(CheckoutService::class)->create($data, (int) Auth::id());

            return response()->json([
                'success' => true,
                'redirect_url' => route('pos.selesai', ['id' => $pesanan->id]),
                'message' => 'Pesanan berhasil disimpan!',
            ]);
        } catch (CheckoutException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Checkout POS gagal.', ['exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan pesanan. Silakan coba lagi.',
            ], 500);
        }
    }

    /**
     * Halaman konfirmasi pesanan selesai (dengan kembalian & tombol cetak)
     * Redirect target setelah bayar berhasil.
     */
    public function selesai($id)
    {
        $pesanan = Pesanan::with(['itemPesanan.produk', 'pengguna'])
            ->where('id_pengguna', Auth::id())
            ->findOrFail($id);
        return view('pos.selesai', compact('pesanan'));
    }

    /**
     * //Tampilkan halaman struk lama (masih diakses dari riwayat)
     */
    public function struk($id)
    {
        $pesanan = Pesanan::with(['itemPesanan.produk', 'pengguna'])
            ->where('id_pengguna', Auth::id())
            ->findOrFail($id);

        return view('pos.struk', compact('pesanan'));
    }

    /**
     * Tampilkan halaman riwayat pesanan kasir
     */
    public function riwayat(Request $request)
    {
        // Ambil pesanan yang dibuat oleh kasir yang sedang login
        $pesanans = Pesanan::with(['itemPesanan'])
            ->where('id_pengguna', Auth::id())
            ->orderBy('tgl_pesanan', 'desc')
            ->paginate(15);

        return view('pos.riwayat', compact('pesanans'));
    }
}
