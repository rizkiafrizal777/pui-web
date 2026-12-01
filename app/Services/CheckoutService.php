<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\ItemPesanan;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\ShiftKasir;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function create(array $data, int $userId): Pesanan
    {
        return DB::transaction(function () use ($data, $userId) {
            $shift = ShiftKasir::where('id_pengguna', $userId)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->first();

            if (!$shift) {
                throw new CheckoutException('Tidak ada sesi shift aktif. Mulai shift sebelum memproses transaksi.');
            }

            $quantities = [];
            foreach ($data['items'] as $item) {
                $productId = (int) $item['id_produk'];
                $quantities[$productId] = ($quantities[$productId] ?? 0) + (int) $item['jumlah'];
            }

            $products = Produk::whereIn('id', array_keys($quantities))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $orderItems = [];
            $totalCents = 0;

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (!$product || !$product->tersedia) {
                    throw new CheckoutException('Salah satu produk tidak tersedia. Muat ulang daftar produk lalu coba lagi.');
                }

                if ($product->stok < $quantity) {
                    throw new CheckoutException("Stok \"{$product->nama_produk}\" tidak mencukupi. Stok tersisa: {$product->stok}.");
                }

                $priceCents = (int) round((float) $product->harga * 100);
                $subtotalCents = $priceCents * $quantity;
                $totalCents += $subtotalCents;

                if ($totalCents > 9_999_999_999) {
                    throw new CheckoutException('Total pesanan melebihi batas transaksi yang didukung.');
                }

                $orderItems[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'price_cents' => $priceCents,
                    'subtotal_cents' => $subtotalCents,
                ];
            }

            if ($totalCents <= 0) {
                throw new CheckoutException('Total pesanan tidak valid.');
            }

            $cashReceivedCents = null;
            $changeCents = null;
            if ($data['metode_bayar'] === 'tunai') {
                $cashReceivedCents = (int) round((float) ($data['uang_diterima'] ?? 0) * 100);
                if ($cashReceivedCents <= 0) {
                    throw new CheckoutException('Uang diterima harus diisi untuk pembayaran tunai.');
                }
                if ($cashReceivedCents < $totalCents) {
                    throw new CheckoutException('Uang yang diterima kurang dari total harga.');
                }
                $changeCents = $cashReceivedCents - $totalCents;
            }

            $order = Pesanan::create([
                'kode_pesanan' => $this->nextOrderCode(),
                'id_pengguna' => $userId,
                'id_shift' => $shift->id,
                'no_meja' => $data['no_meja'] ?? null,
                'total_harga' => $this->asDecimal($totalCents),
                'uang_diterima' => $cashReceivedCents === null ? null : $this->asDecimal($cashReceivedCents),
                'kembalian' => $changeCents === null ? null : $this->asDecimal($changeCents),
                'metode_bayar' => $data['metode_bayar'],
                'status' => 'selesai',
                'tgl_pesanan' => now(),
            ]);

            foreach ($orderItems as $item) {
                $updated = Produk::where('id', $item['product_id'])
                    ->where('tersedia', true)
                    ->where('stok', '>=', $item['quantity'])
                    ->decrement('stok', $item['quantity']);

                if ($updated !== 1) {
                    throw new CheckoutException('Stok berubah saat checkout. Muat ulang keranjang lalu coba lagi.');
                }

                ItemPesanan::create([
                    'id_pesanan' => $order->id,
                    'id_produk' => $item['product_id'],
                    'jumlah' => $item['quantity'],
                    'harga_satuan' => $this->asDecimal($item['price_cents']),
                    'subtotal' => $this->asDecimal($item['subtotal_cents']),
                ]);
            }

            return $order;
        }, 3);
    }

    private function nextOrderCode(): string
    {
        $year = now()->format('Y');
        $lastOrder = Pesanan::whereYear('tgl_pesanan', $year)->orderByDesc('id')->first();
        $sequence = 1;

        if ($lastOrder && preg_match('/^#\d{4}-(\d+)$/', $lastOrder->kode_pesanan, $matches)) {
            $sequence = (int) $matches[1] + 1;
        }

        return '#' . $year . '-' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    private function asDecimal(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
