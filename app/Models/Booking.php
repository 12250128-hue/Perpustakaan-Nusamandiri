<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $table = 'bookings';

    protected $fillable = [
        'id_booking',
        'tgl_booking',
        'batas_ambil',
        'user_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tgl_booking' => 'datetime',
            'batas_ambil' => 'datetime',
        ];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function booking_detail(): HasMany
    {
        return $this->hasMany(BookingDetail::class, 'booking_id');
    }

    public function details(): HasMany
    {
        return $this->booking_detail();
    }
}
