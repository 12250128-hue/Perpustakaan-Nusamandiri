<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('id_booking')->nullable()->unique();
            $table->dateTime('tgl_booking')->nullable();
            $table->dateTime('batas_ambil')->nullable();
        });

        DB::table('bookings')
            ->orderBy('id')
            ->chunkById(100, function ($bookings): void {
                foreach ($bookings as $booking) {
                    $bookingDate = $booking->created_at
                        ? Carbon::parse($booking->created_at)
                        : now();

                    DB::table('bookings')
                        ->where('id', $booking->id)
                        ->update([
                            'id_booking' => 'B'.$bookingDate->format('ymd').str_pad((string) $booking->id, 3, '0', STR_PAD_LEFT),
                            'tgl_booking' => $bookingDate,
                            'batas_ambil' => $bookingDate->copy()->addDay(),
                        ]);
                }
            });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('id_booking')->nullable(false)->change();
            $table->dateTime('tgl_booking')->nullable(false)->change();
            $table->dateTime('batas_ambil')->nullable(false)->change();
            $table->index(['user_id', 'batas_ambil']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'batas_ambil']);
            $table->dropUnique(['id_booking']);
            $table->dropColumn(['id_booking', 'tgl_booking', 'batas_ambil']);
        });
    }
};
