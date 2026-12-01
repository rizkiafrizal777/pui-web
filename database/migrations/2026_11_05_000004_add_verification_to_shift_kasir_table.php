<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('shift_kasir', function (Blueprint $table) {
            $table->enum('status_pemeriksaan', ['belum_diperiksa', 'sudah_diperiksa'])->default('belum_diperiksa')->after('status');
            $table->text('catatan_admin')->nullable()->after('catatan');
            $table->unsignedBigInteger('diperiksa_oleh')->nullable()->after('catatan_admin');
            $table->timestamp('waktu_diperiksa')->nullable()->after('diperiksa_oleh');

            $table->foreign('diperiksa_oleh')->references('id')->on('pengguna')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shift_kasir', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign(['diperiksa_oleh']);
            }
            $table->dropColumn([
                'status_pemeriksaan',
                'catatan_admin',
                'diperiksa_oleh',
                'waktu_diperiksa',
            ]);
        });
    }
};

