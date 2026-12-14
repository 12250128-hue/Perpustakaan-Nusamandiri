<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BukuTamu extends Model
{
    protected $table = 'buku_tamu';

    protected $fillable = [
        'user_id',
        'nama_tamu',
        'institusi',
        'keperluan',
        'kode_tamu',
        'status_verifikasi',
        'verified_at',
        'checkout_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'checkout_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pinjaman(): HasMany
    {
        return $this->hasMany(Pinjam::class, 'buku_tamu_id');
    }
}
