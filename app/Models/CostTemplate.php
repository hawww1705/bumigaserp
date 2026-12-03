<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CostTemplate extends Model
{
    protected $fillable = [
        'nama',
        'deskripsi',
        'prs_tariff_id',
        'solar_mode',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function prsTariff(): BelongsTo
    {
        return $this->belongsTo(PrsTariff::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CostTemplateItem::class)->orderBy('sort_order')->orderBy('id');
    }
}
