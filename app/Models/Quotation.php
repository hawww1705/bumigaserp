<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Quotation extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_DIAJUKAN = 'diajukan';
    public const STATUS_REVIEW_FINANCE = 'review_finance';
    public const STATUS_REVISI = 'revisi';
    public const STATUS_ACC_FINANCE = 'acc_finance';
    public const STATUS_MENUNGGU_MANAJEMEN = 'menunggu_manajemen';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_DIAJUKAN => 'Diajukan',
        self::STATUS_REVIEW_FINANCE => 'Review Finance',
        self::STATUS_REVISI => 'Perlu Revisi',
        self::STATUS_ACC_FINANCE => 'ACC Finance',
        self::STATUS_MENUNGGU_MANAJEMEN => 'Menunggu Manajemen',
        self::STATUS_DISETUJUI => 'Disetujui',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    public const STATUS_TONES = [
        self::STATUS_DRAFT => 'neutral',
        self::STATUS_DIAJUKAN => 'info',
        self::STATUS_REVIEW_FINANCE => 'warning',
        self::STATUS_REVISI => 'danger',
        self::STATUS_ACC_FINANCE => 'success',
        self::STATUS_MENUNGGU_MANAJEMEN => 'warning',
        self::STATUS_DISETUJUI => 'success',
        self::STATUS_DITOLAK => 'danger',
    ];

    public const MODE_FUEL = 'fuel';
    public const MODE_CNG_DIRECT = 'cng_direct';

    protected $fillable = [
        'root_id',
        'parent_id',
        'nomor',
        'version',
        'is_latest_version',
        'status',
        'prospect_id',
        'created_by',
        'judul',
        'lokasi_alamat',
        'lokasi_kota',
        'lokasi_lat',
        'lokasi_lng',
        'jarak_km',
        'jarak_source',
        'jarak_calculated_at',
        'route_duration_text',
        'route_polyline',
        'input_mode',
        'fuel_reference_id',
        'fuel_volume_bulan',
        'fuel_volume_detail',
        'fuel_harga_satuan',
        'cng_m3_input',
        'harga_jual_rp_m3',
        'kurs_usd',
        'harga_beli_usd_mmbtu',
        'hpp_usd_mmbtu',
        'faktor_volume',
        'faktor_harga',
        'jam_operasi_hari',
        'hari_operasi_bulan',
        'prs_tariff_id',
        'take_or_pay_active',
        'take_or_pay_min_m3',
        'solar_mode',
        'solar_km_per_liter',
        'solar_harga_liter',
        'solar_uang_makan',
        'solar_hari',
        'solar_jumlah_unit',
        'solar_tarif_harian',
        'calc_mmbtu_bulan',
        'calc_m3_bulan',
        'calc_m3_per_jam',
        'calc_harga_jual_usd_mmbtu',
        'calc_harga_jual_rp_mmbtu',
        'calc_margin_usd_mmbtu',
        'calc_margin_rp_mmbtu',
        'calc_biaya_cng_klien_bulan',
        'calc_margin_kotor_bulan',
        'calc_total_biaya_bulan',
        'calc_untung_bersih_bulan',
        'calc_margin_persen',
        'calc_biaya_bbm_sekarang_bulan',
        'calc_penghematan_klien_bulan',
        'calc_penghematan_klien_persen',
        'calc_breakeven_rp_m3',
        'is_price_final',
        'submitted_at',
        'approved_at',
        'approved_by',
        'snapshot_json',
        'catatan_marketing',
    ];

    protected $casts = [
        'version' => 'integer',
        'is_latest_version' => 'boolean',
        'lokasi_lat' => 'decimal:7',
        'lokasi_lng' => 'decimal:7',
        'jarak_km' => 'decimal:2',
        'jarak_calculated_at' => 'datetime',
        'fuel_volume_bulan' => 'decimal:4',
        'fuel_harga_satuan' => 'decimal:2',
        'cng_m3_input' => 'decimal:4',
        'harga_jual_rp_m3' => 'decimal:2',
        'kurs_usd' => 'decimal:4',
        'harga_beli_usd_mmbtu' => 'decimal:6',
        'hpp_usd_mmbtu' => 'decimal:6',
        'faktor_volume' => 'decimal:4',
        'faktor_harga' => 'decimal:4',
        'jam_operasi_hari' => 'decimal:2',
        'hari_operasi_bulan' => 'integer',
        'take_or_pay_active' => 'boolean',
        'take_or_pay_min_m3' => 'decimal:4',
        'solar_km_per_liter' => 'decimal:2',
        'solar_harga_liter' => 'decimal:2',
        'solar_uang_makan' => 'decimal:2',
        'solar_hari' => 'integer',
        'solar_jumlah_unit' => 'decimal:2',
        'solar_tarif_harian' => 'decimal:2',
        'calc_mmbtu_bulan' => 'decimal:6',
        'calc_m3_bulan' => 'decimal:6',
        'calc_m3_per_jam' => 'decimal:4',
        'calc_harga_jual_usd_mmbtu' => 'decimal:6',
        'calc_harga_jual_rp_mmbtu' => 'decimal:2',
        'calc_margin_usd_mmbtu' => 'decimal:6',
        'calc_margin_rp_mmbtu' => 'decimal:2',
        'calc_biaya_cng_klien_bulan' => 'decimal:2',
        'calc_margin_kotor_bulan' => 'decimal:2',
        'calc_total_biaya_bulan' => 'decimal:2',
        'calc_untung_bersih_bulan' => 'decimal:2',
        'calc_margin_persen' => 'decimal:4',
        'calc_biaya_bbm_sekarang_bulan' => 'decimal:2',
        'calc_penghematan_klien_bulan' => 'decimal:2',
        'calc_penghematan_klien_persen' => 'decimal:4',
        'calc_breakeven_rp_m3' => 'decimal:2',
        'is_price_final' => 'boolean',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(Prospect::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function fuelReference(): BelongsTo
    {
        return $this->belongsTo(FuelReference::class);
    }

    public function prsTariff(): BelongsTo
    {
        return $this->belongsTo(PrsTariff::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function costItems(): HasMany
    {
        return $this->hasMany(QuotationCostItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(QuotationEvent::class)->orderBy('created_at')->orderBy('id');
    }

    public function allVersions(): Collection
    {
        return self::query()
            ->where('nomor', $this->nomor)
            ->orderBy('version')
            ->get();
    }

    public function scopeVisibleFor(Builder $query, User $user): Builder
    {
        if ($user->isMarketing()) {
            return $query->where('created_by', $user->id);
        }

        return $query;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusTone(): string
    {
        return self::STATUS_TONES[$this->status] ?? 'neutral';
    }

    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT && $this->is_latest_version;
    }

    public function isReadOnly(): bool
    {
        return ! $this->isEditable();
    }

    public function isPriceTemporary(): bool
    {
        return ! $this->is_price_final || $this->status !== self::STATUS_DISETUJUI;
    }

    public function hasNegativeClientSavings(): bool
    {
        return $this->input_mode === self::MODE_FUEL
            && $this->calc_penghematan_klien_bulan !== null
            && (float) $this->calc_penghematan_klien_bulan < 0;
    }

    public function versionCode(): string
    {
        return 'v' . $this->version;
    }

    public static function generateNomor(): string
    {
        $prefix = 'QUO-' . now()->format('Ym') . '-';
        $last = self::query()
            ->where('nomor', 'like', $prefix . '%')
            ->orderByDesc('nomor')
            ->value('nomor');

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', $last, $matches)) {
            $seq = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
