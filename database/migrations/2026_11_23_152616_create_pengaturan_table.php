<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci')->unique();
            $table->string('nilai');
            $table->string('label');
            $table->string('tipe')->default('number');
            $table->timestamps();
        });

        DB::table('pengaturan')->insert([
            [
                'kunci' => 'denda_per_hari',
                'nilai' => '1000',
                'label' => 'Tarif Denda Keterlambatan (Rp/hari)',
                'tipe' => 'number',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kunci' => 'maks_buku_pinjam',
                'nilai' => '3',
                'label' => 'Maksimal Buku Dipinjam Bersamaan',
                'tipe' => 'number',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kunci' => 'durasi_pinjam_default',
                'nilai' => '7',
                'label' => 'Durasi Peminjaman Standar (Hari)',
                'tipe' => 'number',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kunci' => 'durasi_perpanjangan',
                'nilai' => '7',
                'label' => 'Durasi Perpanjangan (Hari)',
                'tipe' => 'number',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
    }
};
