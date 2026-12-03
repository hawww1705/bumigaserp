<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuelReference extends Model
{
    protected $fillable = [
        'code',
        'nama',
        'satuan',
        'btu_per_unit',
        'keterangan',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'btu_per_unit' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(FuelReferenceAudit::class)->latest('created_at');
    }
}
