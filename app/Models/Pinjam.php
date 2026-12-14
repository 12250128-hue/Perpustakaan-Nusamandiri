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
        'buku_tamu_id',
        'tipe_peminjam',
        'nama_tamu',
        'institusi_tamu',
        'asal_wilayah',
        'jenis_identitas',
        'nomor_identitas',
        'identitas_dikembalikan_at',
        'total_denda',
        'id_petugas_pinjam',
    ];

    protected function casts(): array
    {
        return [
            'tgl_pinjam' => 'datetime',
            'identitas_dikembalikan_at' => 'datetime',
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

    public function bukuTamu(): BelongsTo
    {
        return $this->belongsTo(BukuTamu::class, 'buku_tamu_id');
    }

    public function petugas_pinjam(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas_pinjam');
    }

    public function isTamu(): bool
    {
        return $this->tipe_peminjam === 'tamu' || $this->id_user === null;
    }

    public function isLuarWilayah(): bool
    {
        return $this->asal_wilayah === 'luar_wilayah';
    }

    public function namaPeminjam(): string
    {
        if (! $this->isTamu() && $this->anggota) {
            return $this->anggota->nama;
        }

        return $this->nama_tamu ?: '-';
    }

    public function labelIdentitas(): ?string
    {
        if (! $this->nomor_identitas) {
            return null;
        }

        $jenisLabel = match ($this->jenis_identitas) {
            'ktp' => 'KTP (NIK)',
            'kartu_pelajar' => 'Kartu Pelajar (NIM/NIS)',
            default => 'Identitas',
        };

        return "{$jenisLabel}: {$this->nomor_identitas}";
    }
}
