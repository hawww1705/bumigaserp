<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class FuelReferenceAudit extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'fuel_reference_id',
        'user_id',
        'old_nama',
        'new_nama',
        'old_satuan',
        'new_satuan',
        'old_btu_per_unit',
        'new_btu_per_unit',
        'reason',
        'created_at',
    ];

    protected $casts = [
        'old_btu_per_unit' => 'decimal:4',
        'new_btu_per_unit' => 'decimal:4',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Audit perubahan referensi bahan bakar bersifat permanen dan tidak boleh diubah.');
        });

        static::deleting(function () {
            throw new LogicException('Audit perubahan referensi bahan bakar bersifat permanen dan tidak boleh dihapus.');
        });
    }

    public function fuelReference(): BelongsTo
    {
        return $this->belongsTo(FuelReference::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
