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
            $table->timestamp('return_requested_at')->nullable()->after('tgl_pengembalian');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pinjam_detail', function (Blueprint $table) {
            $table->dropColumn('return_requested_at');
        });
    }
};
