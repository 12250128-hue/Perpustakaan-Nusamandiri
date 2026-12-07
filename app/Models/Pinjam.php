<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pinjam extends Model
{
    protected $table = 'pinjam';

    protected $fillable = [
        'no_pinjam',
        'tgl_pinjam',
        'id_booking',
        'id_user',
        'total_denda',
        'id_petugas_pinjam',
    ];

    protected function casts(): array
    {
        return [
            'tgl_pinjam' => 'datetime',
            'total_denda' => 'decimal:2',
        ];
    }

    public function pinjam_detail(): HasMany
    {
        return $this->hasMany(PinjamDetail::class, 'no_pinjam', 'no_pinjam');
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function petugas_pinjam(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas_pinjam');
    }
}
