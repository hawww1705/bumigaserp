<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CostTemplateItem extends Model
{
    protected $fillable = [
        'cost_template_id',
        'kategori',
        'nama',
        'qty',
        'tarif',
        'basis',
        'penerima_fee',
        'meta_json',
        'sort_order',
    ];

    protected $casts = [
        'qty' => 'decimal:4',
        'tarif' => 'decimal:2',
        'meta_json' => 'array',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(CostTemplate::class, 'cost_template_id');
    }
}
