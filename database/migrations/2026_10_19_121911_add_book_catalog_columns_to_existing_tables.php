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
        Schema::table('kategori', function (Blueprint $table): void {
            if (! Schema::hasColumn('kategori', 'nama_kategori')) {
                $table->string('nama_kategori', 30);
            }
        });

        Schema::table('buku', function (Blueprint $table): void {
            if (! Schema::hasColumn('buku', 'judul_buku')) {
                $table->string('judul_buku', 128)->nullable();
            }

            if (! Schema::hasColumn('buku', 'id_kategori')) {
                $table->unsignedInteger('id_kategori')->nullable();
            }

            if (! Schema::hasColumn('buku', 'pengarang')) {
                $table->string('pengarang', 64)->nullable();
            }

            if (! Schema::hasColumn('buku', 'penerbit')) {
                $table->string('penerbit', 64)->nullable();
            }

            if (! Schema::hasColumn('buku', 'tahun_terbit')) {
                $table->year('tahun_terbit')->nullable();
            }

            if (! Schema::hasColumn('buku', 'isbn')) {
                $table->string('isbn', 64)->nullable();
            }

            if (! Schema::hasColumn('buku', 'stok')) {
                $table->unsignedInteger('stok')->nullable();
            }

            if (! Schema::hasColumn('buku', 'dipinjam')) {
                $table->unsignedInteger('dipinjam')->nullable();
            }

            if (! Schema::hasColumn('buku', 'dibooking')) {
                $table->unsignedInteger('dibooking')->nullable();
            }

            if (! Schema::hasColumn('buku', 'image')) {
                $table->string('image', 256)->default('cover-buku/book-default-cover.jpg');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserve the repaired schema: some databases received these columns
        // from the original create-table migrations before this repair ran.
    }
};
