<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'settings';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** Periode aktif <= app.tahun_hanya_q4: cuma Q4 yang aktif, jadi label "TW 4" tampil sebagai "Tahunan". */
    public static function hanyaQ4(): bool
    {
        return (int) static::get('periode_aktif', (string) now()->year) <= config('app.tahun_hanya_q4');
    }
}
