<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    protected $fillable = [
        'user_id',
        'modul',
        'aksi',
        'deskripsi',
        'subject_type',
        'subject_id',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $modul, string $aksi, string $deskripsi, ?Model $subject = null): void
    {
        self::create([
            'user_id' => Auth::id(),
            'modul' => $modul,
            'aksi' => $aksi,
            'deskripsi' => $deskripsi,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'ip_address' => request()?->ip(),
        ]);
    }
}
