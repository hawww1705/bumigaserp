<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class QuotationEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'quotation_id',
        'from_status',
        'to_status',
        'action',
        'user_id',
        'notes',
        'snapshot_omzet',
        'snapshot_biaya',
        'snapshot_untung',
        'snapshot_margin_persen',
        'snapshot_penghematan',
        'snapshot_harga_jual_usd',
        'created_at',
    ];

    protected $casts = [
        'snapshot_omzet' => 'decimal:2',
        'snapshot_biaya' => 'decimal:2',
        'snapshot_untung' => 'decimal:2',
        'snapshot_margin_persen' => 'decimal:4',
        'snapshot_penghematan' => 'decimal:2',
        'snapshot_harga_jual_usd' => 'decimal:6',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Riwayat status penawaran (quotation_events) bersifat permanen dan tidak boleh diubah.');
        });

        static::deleting(function () {
            throw new LogicException('Riwayat status penawaran (quotation_events) bersifat permanen dan tidak boleh dihapus.');
        });
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'dibuat' => 'Draft Dibuat',
            'ajukan' => 'Diajukan ke Finance',
            'mulai_review' => 'Mulai Review Finance',
            'acc_finance' => 'ACC Finance',
            'minta_revisi' => 'Minta Revisi',
            'buat_versi_revisi' => 'Versi Revisi Dibuat',
            'kirim_manajemen' => 'Diteruskan ke Manajemen',
            'setujui_manajemen' => 'Disetujui Manajemen',
            'tolak_manajemen' => 'Ditolak Manajemen',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }
}
