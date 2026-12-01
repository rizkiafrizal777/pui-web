<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Pesanan;
use App\Exceptions\CheckoutException;
use App\Services\CheckoutService;
use Illuminate\Support\Facades\Log;

class PesananController extends Controller
{
    /**
     * Mengambil riwayat pesanan (khusus untuk user yang sedang login)
     */
    public function index(Request $request)
    {
        // $request->user() tersedia jika menggunakan middleware auth:sanctum
        $pesanans = Pesanan::with(['itemPesanan.produk'])
            ->where('id_pengguna', $request->user()->id)
            ->orderBy('tgl_pesanan', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Riwayat pesanan berhasil diambil.',
            'data' => $pesanans
        ], 200);
    }

    // Melihat detail satu pesanan (struk)
    public function show(Request $request, $id)
    {
        $query = Pesanan::with(['itemPesanan.produk', 'pengguna'])->where('id', $id);
        if ($request->user()->role !== 'admin') {
            $query->where('id_pengguna', $request->user()->id);
        }
        $pesanan = $query->first();

        if (!$pesanan) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail pesanan berhasil diambil.',
            'data' => $pesanan
        ], 200);
    }

    // Proses simpan pesanan / checkout (API)
    public function store(Request $request)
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
            $pesanan = app(CheckoutService::class)->create($data, (int) $request->user()->id);
            $pesanan->load('itemPesanan.produk');

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil disimpan.',
                'data' => $pesanan,
            ], 201);
        } catch (CheckoutException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Checkout API gagal.', ['exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan pesanan. Silakan coba lagi.',
            ], 500);
        }
    }
}
