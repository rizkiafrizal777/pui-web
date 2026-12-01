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
        Schema::create('jenis_shift', function (Blueprint $table) {
            $table->id();
            $table->string('nama_shift', 50)->unique();
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->boolean('is_aktif')->default(true);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });

        // Seed data awal jenis shift referensi
        DB::table('jenis_shift')->insert([
            [
                'nama_shift'  => 'pagi',
                'jam_mulai'   => '07:00:00',
                'jam_selesai' => '15:00:00',
                'is_aktif'    => true,
                'keterangan'  => 'Shift pagi operasional utama',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'nama_shift'  => 'sore',
                'jam_mulai'   => '15:00:00',
                'jam_selesai' => '23:00:00',
                'is_aktif'    => true,
                'keterangan'  => 'Shift sore & jam ramai',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'nama_shift'  => 'malam',
                'jam_mulai'   => '23:00:00',
                'jam_selesai' => '07:00:00',
                'is_aktif'    => true,
                'keterangan'  => 'Shift malam melintasi tengah malam',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jenis_shift');
    }
};

