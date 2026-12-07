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
        Schema::table('pinjam_detail', function (Blueprint $table) {
            $table->timestamp('extended_at')->nullable()->after('return_requested_at');
            $table->enum('denda_status', ['belum', 'lunas'])->default('belum')->after('denda');
            $table->enum('kondisi_buku', ['baik', 'rusak', 'hilang'])->default('baik')->after('denda_status');
            $table->text('catatan_kondisi')->nullable()->after('kondisi_buku');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pinjam_detail', function (Blueprint $table) {
            $table->dropColumn(['extended_at', 'denda_status', 'kondisi_buku', 'catatan_kondisi']);
        });
    }
};
