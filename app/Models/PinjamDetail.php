<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PinjamDetail extends Model
{
    protected $table = 'pinjam_detail';

    protected $fillable = [
        'no_pinjam',
        'id_buku',
        'tgl_kembali',
        'tgl_pengembalian',
        'return_requested_at',
        'extended_at',
        'status',
        'denda',
        'denda_kerusakan',
        'denda_status',
        'kondisi_buku',
        'catatan_kondisi',
        'lama_pinjam',
        'id_petugas_kembali',
    ];

    protected function casts(): array
    {
        return [
            'tgl_kembali' => 'datetime',
            'tgl_pengembalian' => 'datetime',
            'return_requested_at' => 'datetime',
            'extended_at' => 'datetime',
            'denda' => 'decimal:2',
            'denda_kerusakan' => 'decimal:2',
        ];
    }

    public function pinjam(): BelongsTo
    {
        return $this->belongsTo(Pinjam::class, 'no_pinjam', 'no_pinjam');
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'id_buku');
    }

    public function petugas_kembali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas_kembali');
    }

    public function canBeExtended(): bool
    {
        return $this->status === 'Pinjam'
            && $this->extended_at === null
            && ($this->tgl_kembali === null || ! $this->tgl_kembali->isPast());
    }

    public function hariTerlambat(): ?int
    {
        if ($this->tgl_kembali === null) {
            return null;
        }

        $targetDate = $this->tgl_pengembalian ?? now();
        $secondsLate = $this->tgl_kembali->diffInSeconds($targetDate, false);

        return max(0, (int) ceil($secondsLate / 86400));
    }

    public function dendaKeterlambatan(): ?float
    {
        $lateDays = $this->hariTerlambat();

        return $lateDays === null ? null : (float) $this->denda * $lateDays;
    }

    public function totalDenda(): ?float
    {
        $lateFine = $this->dendaKeterlambatan();
        $damageFine = (float) ($this->denda_kerusakan ?? 0);

        if ($lateFine === null) {
            return $damageFine > 0 ? $damageFine : null;
        }

        return $lateFine + $damageFine;
    }
}
