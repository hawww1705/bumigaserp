<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistanceCache extends Model
{
    protected $fillable = [
        'cache_key',
        'origin_lat',
        'origin_lng',
        'dest_lat',
        'dest_lng',
        'distance_km',
        'duration_text',
        'encoded_polyline',
        'provider',
        'raw_response',
        'calculated_at',
    ];

    protected $casts = [
        'origin_lat' => 'decimal:7',
        'origin_lng' => 'decimal:7',
        'dest_lat' => 'decimal:7',
        'dest_lng' => 'decimal:7',
        'distance_km' => 'decimal:2',
        'raw_response' => 'array',
        'calculated_at' => 'datetime',
    ];
}
