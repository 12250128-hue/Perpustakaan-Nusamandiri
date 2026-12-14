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
        Schema::table('pinjam', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_user')->nullable()->change();
            $table->foreignId('buku_tamu_id')->nullable()->after('id_user')->constrained('buku_tamu')->nullOnDelete();
            $table->enum('tipe_peminjam', ['member', 'tamu'])->default('member')->after('buku_tamu_id');
            $table->string('nama_tamu', 128)->nullable()->after('tipe_peminjam');
            $table->string('institusi_tamu', 128)->nullable()->after('nama_tamu');
            $table->enum('asal_wilayah', ['dalam_wilayah', 'luar_wilayah'])->nullable()->after('institusi_tamu');
            $table->enum('jenis_identitas', ['ktp', 'kartu_pelajar'])->nullable()->after('asal_wilayah');
            $table->string('nomor_identitas', 64)->nullable()->after('jenis_identitas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pinjam', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('buku_tamu_id');
            $table->dropColumn([
                'tipe_peminjam',
                'nama_tamu',
                'institusi_tamu',
                'asal_wilayah',
                'jenis_identitas',
                'nomor_identitas',
            ]);
            $table->unsignedBigInteger('id_user')->nullable(false)->change();
        });
    }
};
