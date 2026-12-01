<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    use HasFactory;

    protected $table = 'produk';

    protected $fillable = [
        'nama_produk',
        'harga',
        'id_kategori',
        'foto',
        'deskripsi',
        'tersedia',
        'stok',
        'stok_minimum',
    ];

    protected $casts = [
        'harga'        => 'decimal:2',
        'stok'         => 'integer',
        'stok_minimum' => 'integer',
    ];

    /**
     * Cek apakah stok berada di bawah atau sama dengan stok minimum (default 5 jika tidak diset).
     */
    public function getIsStokMenipisAttribute(): bool
    {
        $min = $this->stok_minimum ?? 5;
        return $this->stok <= $min;
    }

    /**
     * Cek apakah stok sudah 0 / habis.
     */
    public function getIsStokHabisAttribute(): bool
    {
        return $this->stok <= 0;
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'id_kategori');
    }

    public function itemPesanan()
    {
        return $this->hasMany(ItemPesanan::class, 'id_produk');
    }
}
