<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingDetail extends Model
{
    protected $fillable = [
        'booking_id',
        'buku_id',
        'jumlah',
        'lama_pinjam',
    ];

    protected $table = 'booking_details';

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class);
    }
}
