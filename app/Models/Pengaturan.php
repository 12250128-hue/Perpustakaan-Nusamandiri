<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'kunci',
        'nilai',
        'label',
        'tipe',
    ];

    public static function getNilai(string $kunci, mixed $default = null): mixed
    {
        return static::query()->where('kunci', $kunci)->value('nilai') ?? $default;
    }

    public static function setNilai(string $kunci, mixed $nilai): void
    {
        static::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => (string) $nilai]);
    }
}
