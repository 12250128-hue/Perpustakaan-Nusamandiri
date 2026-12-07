<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BukuTamu extends Model
{
    protected $table = 'buku_tamu';

    protected $fillable = [
        'user_id',
        'nama_tamu',
        'institusi',
        'keperluan',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
