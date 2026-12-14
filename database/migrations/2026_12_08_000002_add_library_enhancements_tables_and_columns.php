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
        Schema::table('buku_tamu', function (Blueprint $table): void {
            $table->string('kode_tamu', 32)->nullable()->unique()->after('keperluan');
            $table->enum('status_verifikasi', ['terverifikasi', 'menunggu', 'selesai'])
                ->default('terverifikasi')
                ->after('kode_tamu');
            $table->timestamp('verified_at')->nullable()->after('status_verifikasi');
            $table->timestamp('checkout_at')->nullable()->after('verified_at');
        });

        Schema::table('pinjam', function (Blueprint $table): void {
            $table->timestamp('identitas_dikembalikan_at')->nullable()->after('nomor_identitas');
        });

        Schema::table('pinjam_detail', function (Blueprint $table): void {
            $table->decimal('denda_kerusakan', 10, 2)->default(0)->after('denda');
        });

        Schema::create('reservasi_buku', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('buku_id')->constrained('buku')->cascadeOnDelete();
            $table->enum('status', ['menunggu', 'siap_diambil', 'selesai', 'dibatalkan'])->default('menunggu');
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('modul', 64);
            $table->string('aksi', 100);
            $table->text('deskripsi');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('stock_opnames', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_opname', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->enum('status', ['draft', 'selesai'])->default('draft');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_opname_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opnames')->cascadeOnDelete();
            $table->foreignId('buku_id')->constrained('buku')->cascadeOnDelete();
            $table->unsignedInteger('stok_sistem');
            $table->unsignedInteger('stok_fisik')->default(0);
            $table->integer('selisih')->default(0);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->unique(['stock_opname_id', 'buku_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_opname_items');
        Schema::dropIfExists('stock_opnames');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('reservasi_buku');

        Schema::table('pinjam_detail', function (Blueprint $table): void {
            $table->dropColumn('denda_kerusakan');
        });

        Schema::table('pinjam', function (Blueprint $table): void {
            $table->dropColumn('identitas_dikembalikan_at');
        });

        Schema::table('buku_tamu', function (Blueprint $table): void {
            $table->dropUnique(['kode_tamu']);
            $table->dropColumn(['kode_tamu', 'status_verifikasi', 'verified_at', 'checkout_at']);
        });
    }
};
