<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('shift_kasir', function (Blueprint $table) {
            $table->timestamp('waktu_mulai')->nullable()->after('jam_mulai');
            $table->timestamp('waktu_selesai')->nullable()->after('jam_selesai');
            $table->decimal('modal_awal', 12, 2)->default(0)->after('status');
            $table->decimal('total_penjualan', 12, 2)->default(0)->after('modal_awal');
            $table->decimal('total_tunai', 12, 2)->default(0)->after('total_penjualan');
            $table->decimal('total_qris', 12, 2)->default(0)->after('total_tunai');
            $table->decimal('total_transfer', 12, 2)->default(0)->after('total_qris');
            $table->decimal('total_pengeluaran', 12, 2)->default(0)->after('total_transfer');
            $table->integer('jumlah_transaksi')->default(0)->after('total_pengeluaran');
            $table->decimal('kas_seharusnya', 12, 2)->default(0)->after('jumlah_transaksi');
            $table->decimal('kas_aktual', 12, 2)->nullable()->after('kas_seharusnya');
            $table->decimal('selisih', 12, 2)->nullable()->after('kas_aktual');
            $table->text('catatan')->nullable()->after('selisih');
            $table->unsignedBigInteger('ditutup_oleh')->nullable()->after('catatan');
            $table->text('alasan_force_close')->nullable()->after('ditutup_oleh');
            $table->boolean('is_force_close')->default(false)->after('alasan_force_close');

            $table->foreign('ditutup_oleh')->references('id')->on('pengguna')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shift_kasir', function (Blueprint $table) {
            if (\Illuminate\Support\Facades\DB::getDriverName() !== 'sqlite') {
                $table->dropForeign(['ditutup_oleh']);
            }
            $table->dropColumn([
                'waktu_mulai',
                'waktu_selesai',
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
            ]);
        });
    }
};
