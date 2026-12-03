<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationCostItem extends Model
{
    public const BASIS_PER_BULAN = 'per_bulan';
    public const BASIS_PER_RIT = 'per_rit';
    public const BASIS_PER_M3 = 'per_m3';
    public const BASIS_PER_HARI = 'per_hari';

    public const BASES = [
        self::BASIS_PER_BULAN => 'Per Bulan',
        self::BASIS_PER_RIT => 'Per Rit',
        self::BASIS_PER_M3 => 'Per m3',
        self::BASIS_PER_HARI => 'Per Hari',
    ];

    public const CATEGORIES = [
        'prs' => 'Biaya PRS (incl. Gas Meter)',
        'operator' => 'Gaji Operator',
        'sewa_gtm' => 'Sewa GTM 5 FT / 10 FT',
        'sewa_cradle' => 'Sewa Cradle 5 FT',
        'solar_ritase' => 'Solar & Ritase',
        'ritase_supir' => 'Ritase Supir GTM (2 Orang)',
        'toll' => 'Biaya Toll',
        'administrasi' => 'Biaya Administrasi',
        'planner' => 'Biaya Planner',
        'fee' => 'Fee per m3',
        'lain_lain' => 'Biaya Lain-lain',
    ];

    protected $fillable = [
        'quotation_id',
        'kategori',
        'nama',
        'qty',
        'tarif',
        'basis',
        'total',
        'is_manual_override',
        'penerima_fee',
        'meta_json',
        'sort_order',
    ];

    protected $casts = [
        'qty' => 'decimal:4',
        'tarif' => 'decimal:2',
        'total' => 'decimal:2',
        'is_manual_override' => 'boolean',
        'meta_json' => 'array',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->kategori] ?? ucfirst(str_replace('_', ' ', $this->kategori));
    }

    public function basisLabel(): string
    {
        return self::BASES[$this->basis] ?? $this->basis;
    }

    public static function defaultCatalog(): array
    {
        return [
            ['kategori' => 'prs', 'nama' => 'Biaya PRS per bulan (include gas meter)', 'qty' => 1, 'tarif' => 0, 'basis' => self::BASIS_PER_BULAN],
            ['kategori' => 'operator', 'nama' => 'Gaji Operator', 'qty' => 1, 'tarif' => 0, 'basis' => self::BASIS_PER_BULAN],
            ['kategori' => 'sewa_gtm', 'nama' => 'Sewa GTM 10 FT', 'qty' => 0, 'tarif' => 27500000, 'basis' => self::BASIS_PER_BULAN],
            ['kategori' => 'sewa_cradle', 'nama' => 'Sewa Cradle 5 FT', 'qty' => 0, 'tarif' => 5500000, 'basis' => self::BASIS_PER_BULAN],
            ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase', 'qty' => 1, 'tarif' => 0, 'basis' => self::BASIS_PER_HARI],
            ['kategori' => 'ritase_supir', 'nama' => 'Ritase Supir GTM (2 Orang)', 'qty' => 0, 'tarif' => 0, 'basis' => self::BASIS_PER_RIT],
            ['kategori' => 'toll', 'nama' => 'Biaya Toll', 'qty' => 0, 'tarif' => 500000, 'basis' => self::BASIS_PER_RIT],
            ['kategori' => 'administrasi', 'nama' => 'Biaya Administrasi', 'qty' => 1, 'tarif' => 0, 'basis' => self::BASIS_PER_BULAN],
            ['kategori' => 'planner', 'nama' => 'Biaya Planner', 'qty' => 1, 'tarif' => 0, 'basis' => self::BASIS_PER_BULAN],
            ['kategori' => 'fee', 'nama' => 'Fee per m3', 'qty' => 1, 'tarif' => 0, 'basis' => self::BASIS_PER_M3],
            ['kategori' => 'lain_lain', 'nama' => 'Biaya Lain-lain', 'qty' => 1, 'tarif' => 0, 'basis' => self::BASIS_PER_BULAN],
        ];
    }
}
