<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrsTariff extends Model
{
    protected $fillable = [
        'nama',
        'kapasitas_m3_jam',
        'tarif_bulanan',
        'include_gas_meter',
        'keterangan',
        'is_active',
    ];

    protected $casts = [
        'kapasitas_m3_jam' => 'decimal:2',
        'tarif_bulanan' => 'decimal:2',
        'include_gas_meter' => 'boolean',
        'is_active' => 'boolean',
    ];

    public static function recommendForHourlyM3(float $hourlyM3): ?self
    {
        $match = self::query()
            ->where('is_active', true)
            ->where('kapasitas_m3_jam', '>=', $hourlyM3)
            ->orderBy('kapasitas_m3_jam')
            ->first();

        if ($match) {
            return $match;
        }

        return self::query()
            ->where('is_active', true)
            ->orderByDesc('kapasitas_m3_jam')
            ->first();
    }
}
