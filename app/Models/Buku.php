<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Buku extends Model
{
    use HasFactory;

    protected $table = 'buku';

    protected $guarded = [
        'id',
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori');
    }

    public function bookingDetails(): HasMany
    {
        return $this->hasMany(BookingDetail::class);
    }

    public function ulasan(): HasMany
    {
        return $this->hasMany(Ulasan::class, 'buku_id');
    }

    public function wishlist(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'buku_id');
    }

    public function reservasi(): HasMany
    {
        return $this->hasMany(ReservasiBuku::class, 'buku_id');
    }

    public function pinjamDetails(): HasMany
    {
        return $this->hasMany(PinjamDetail::class, 'id_buku');
    }

    public function averageRating(): float
    {
        return round((float) ($this->ulasan()->avg('rating') ?? 0), 1);
    }

    public function totalReviews(): int
    {
        return $this->ulasan()->count();
    }

    public function availableStock(): int
    {
        return max(0, (int) $this->stok);
    }
}
