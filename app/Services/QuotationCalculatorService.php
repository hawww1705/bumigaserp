<?php

namespace App\Services;

use App\Models\FuelReference;
use App\Models\PrsTariff;
use App\Models\Quotation;
use App\Models\QuotationCostItem;

/**
 * Sumber kebenaran tunggal untuk seluruh rumus studi kelayakan & penawaran CNG PT Bumigas.
 * Menggunakan bcmath presisi tinggi (scale internal 12) dan pembulatan HALF_UP ke 2 desimal untuk nominal Rupiah.
 */
class QuotationCalculatorService
{
    private const SCALE = 12;

    /**
     * Pembulatan HALF_UP berbasis string bcmath agar bebas error floating-point.
     */
    public function bcRound(string $number, int $precision = 2): string
    {
        $number = $this->normalizeDecimal($number);
        $negative = str_starts_with($number, '-');

        if ($precision <= 0) {
            $rounded = $negative
                ? bcsub($number, '0.5', 0)
                : bcadd($number, '0.5', 0);
        } else {
            $half = '0.' . str_repeat('0', $precision) . '5';
            $rounded = $negative
                ? bcsub($number, $half, $precision)
                : bcadd($number, $half, $precision);
        }

        // Hindari "-0.00"
        if (bccomp($rounded, '0', $precision) === 0) {
            return $precision > 0 ? '0.' . str_repeat('0', $precision) : '0';
        }

        return $rounded;
    }

    public function normalizeDecimal(mixed $value, string $default = '0'): string
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (is_int($value) || is_float($value)) {
            return number_format((float) $value, 10, '.', '');
        }

        $str = trim((string) $value);
        if ($str === '') {
            return $default;
        }

        // Terima format angka dengan titik/koma
        if (str_contains($str, ',') && str_contains($str, '.')) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        } elseif (str_contains($str, ',')) {
            $str = str_replace(',', '.', $str);
        }

        if (! is_numeric($str)) {
            return $default;
        }

        return $str;
    }

    /**
     * Hitung Solar & Ritase (otomatis atau manual).
     *
     * Otomatis:
     *   per_rit = (jarak_km * 2 / km_per_liter) * harga_solar + uang_makan
     *   total   = per_rit * hari * jumlah_unit
     * Manual:
     *   total   = tarif_harian * hari
     */
    public function calculateSolarRitase(array $params): array
    {
        $mode = ($params['solar_mode'] ?? 'manual') === 'otomatis' ? 'otomatis' : 'manual';
        $hari = $this->normalizeDecimal($params['solar_hari'] ?? 30, '30');

        if ($mode === 'otomatis') {
            $jarakKm = $this->normalizeDecimal($params['jarak_km'] ?? 0);
            $kmPerLiter = $this->normalizeDecimal($params['solar_km_per_liter'] ?? 5, '5');
            $hargaSolar = $this->normalizeDecimal($params['solar_harga_liter'] ?? 6800, '6800');
            $uangMakan = $this->normalizeDecimal($params['solar_uang_makan'] ?? 250000, '250000');
            $jumlahUnit = $this->normalizeDecimal($params['solar_jumlah_unit'] ?? 1, '1');

            $ppKm = bcmul($jarakKm, '2', self::SCALE);
            $literPerRit = bccomp($kmPerLiter, '0', self::SCALE) > 0
                ? bcdiv($ppKm, $kmPerLiter, self::SCALE)
                : '0';
            $bbmPerRit = bcmul($literPerRit, $hargaSolar, self::SCALE);
            $perRit = bcadd($bbmPerRit, $uangMakan, self::SCALE);
            $totalRitBulan = bcmul($hari, $jumlahUnit, self::SCALE);
            $totalExact = bcmul($perRit, $totalRitBulan, self::SCALE);

            return [
                'mode' => 'otomatis',
                'per_rit' => $this->bcRound($perRit, 2),
                'liter_per_rit' => $this->bcRound($literPerRit, 2),
                'bbm_per_rit' => $this->bcRound($bbmPerRit, 2),
                'qty' => $this->bcRound($totalRitBulan, 4),
                'tarif' => $this->bcRound($perRit, 2),
                'basis' => QuotationCostItem::BASIS_PER_RIT,
                'total' => $this->bcRound($totalExact, 2),
            ];
        }

        $tarifHarian = $this->normalizeDecimal($params['solar_tarif_harian'] ?? 0);
        $totalExact = bcmul($tarifHarian, $hari, self::SCALE);

        return [
            'mode' => 'manual',
            'per_rit' => $this->bcRound($tarifHarian, 2),
            'liter_per_rit' => '0.00',
            'bbm_per_rit' => '0.00',
            'qty' => $this->bcRound($hari, 4),
            'tarif' => $this->bcRound($tarifHarian, 2),
            'basis' => QuotationCostItem::BASIS_PER_HARI,
            'total' => $this->bcRound($totalExact, 2),
        ];
    }

    /**
     * Hitung seluruh angka studi kelayakan penawaran secara murni (stateless).
     *
     * @param  array  $input  Input penawaran (mode, fuel/cng, harga, kurs, faktor, jam operasi, solar)
     * @param  array  $costItems  Array item biaya [{kategori, nama, qty, tarif, basis, total, is_manual_override, penerima_fee, meta_json}]
     * @return array  Hasil terhitung lengkap (semua nilai string decimal terstandardisasi + ringkasan)
     */
    public function calculate(array $input, array $costItems = []): array
    {
        $mode = ($input['input_mode'] ?? Quotation::MODE_FUEL) === Quotation::MODE_CNG_DIRECT
            ? Quotation::MODE_CNG_DIRECT
            : Quotation::MODE_FUEL;

        $faktorVolume = $this->normalizeDecimal($input['faktor_volume'] ?? 27.85, '27.85');
        $faktorHarga = $this->normalizeDecimal($input['faktor_harga'] ?? 27.85, '27.85');
        $kursUsd = $this->normalizeDecimal($input['kurs_usd'] ?? 19000, '19000');
        $hargaJualRpM3 = $this->normalizeDecimal($input['harga_jual_rp_m3'] ?? 0);
        $hargaBeliUsd = $this->normalizeDecimal($input['harga_beli_usd_mmbtu'] ?? 0);
        $hppUsd = $this->normalizeDecimal($input['hpp_usd_mmbtu'] ?? 0);
        $jamOperasi = $this->normalizeDecimal($input['jam_operasi_hari'] ?? 8, '8');
        $hariOperasi = $this->normalizeDecimal($input['hari_operasi_bulan'] ?? 30, '30');

        // 1. Kebutuhan energi: mmbtu_bulan dan m3_bulan
        $biayaBbmSekarang = null;
        if ($mode === Quotation::MODE_FUEL) {
            $volume = $this->normalizeDecimal($input['fuel_volume_bulan'] ?? 0);
            $btuPerUnit = $this->normalizeDecimal($input['btu_per_unit'] ?? 0);
            $hargaSatuanBbm = $this->normalizeDecimal($input['fuel_harga_satuan'] ?? 0);

            $mmbtuExact = bcdiv(bcmul($volume, $btuPerUnit, self::SCALE), '1000000', self::SCALE);
            $m3Exact = bcmul($mmbtuExact, $faktorVolume, self::SCALE);
            $biayaBbmSekarang = $this->bcRound(bcmul($volume, $hargaSatuanBbm, self::SCALE), 2);
        } else {
            $m3Exact = $this->normalizeDecimal($input['cng_m3_input'] ?? 0);
            $mmbtuExact = bccomp($faktorVolume, '0', self::SCALE) > 0
                ? bcdiv($m3Exact, $faktorVolume, self::SCALE)
                : '0';
        }

        // 2. Harga jual USD/MMBTU = harga_jual_rp_m3 * faktor_harga / kurs_usd
        $hargaJualRpMmbtuExact = bcmul($hargaJualRpM3, $faktorHarga, self::SCALE);
        $hargaJualUsdExact = bccomp($kursUsd, '0', self::SCALE) > 0
            ? bcdiv($hargaJualRpMmbtuExact, $kursUsd, self::SCALE)
            : '0';

        // 3. Margin USD/MMBTU = harga_jual_usd_mmbtu - harga_beli_usd_mmbtu - hpp_usd_mmbtu
        $marginUsdExact = bcsub(bcsub($hargaJualUsdExact, $hargaBeliUsd, self::SCALE), $hppUsd, self::SCALE);
        $marginRpMmbtuExact = bcmul($marginUsdExact, $kursUsd, self::SCALE);

        // 4. Biaya CNG klien / bulan (= omzet, tanpa PPN) = mmbtu_bulan * harga_jual_usd_mmbtu * kurs_usd
        $omzetExact = bcmul(bcmul($mmbtuExact, $hargaJualUsdExact, self::SCALE), $kursUsd, self::SCALE);
        $biayaCngKlienBulan = $this->bcRound($omzetExact, 2);

        // 5. Margin kotor / bulan = margin_usd_mmbtu * kurs_usd * mmbtu_bulan
        $marginKotorExact = bcmul(bcmul($marginUsdExact, $kursUsd, self::SCALE), $mmbtuExact, self::SCALE);
        $marginKotorBulan = $this->bcRound($marginKotorExact, 2);

        // 6. Total biaya operasional internal / bulan
        $solarCalc = $this->calculateSolarRitase($input);
        $resolvedItems = [];
        $totalBiayaBulan = '0.00';

        foreach ($costItems as $index => $item) {
            $kategori = (string) ($item['kategori'] ?? 'lain_lain');
            $nama = (string) ($item['nama'] ?? (QuotationCostItem::CATEGORIES[$kategori] ?? 'Biaya Lain'));
            $basis = (string) ($item['basis'] ?? QuotationCostItem::BASIS_PER_BULAN);
            $isManualOverride = ! empty($item['is_manual_override']);
            $qty = $this->normalizeDecimal($item['qty'] ?? 1);
            $tarif = $this->normalizeDecimal($item['tarif'] ?? 0);
            $meta = is_array($item['meta_json'] ?? null) ? $item['meta_json'] : [];

            if ($isManualOverride) {
                $itemTotal = $this->bcRound($this->normalizeDecimal($item['total'] ?? 0), 2);
            } elseif ($kategori === 'solar_ritase' && (! empty($input['sync_solar_item']) || ! empty($meta['use_quotation_solar']))) {
                $qty = $solarCalc['qty'];
                $tarif = $solarCalc['tarif'];
                $basis = $solarCalc['basis'];
                $itemTotal = $solarCalc['total'];
                $meta = array_merge($meta, [
                    'use_quotation_solar' => true,
                    'mode' => $solarCalc['mode'],
                    'per_rit' => $solarCalc['per_rit'],
                    'liter_per_rit' => $solarCalc['liter_per_rit'],
                    'bbm_per_rit' => $solarCalc['bbm_per_rit'],
                ]);
            } elseif ($basis === QuotationCostItem::BASIS_PER_M3) {
                // Fee per m3 = tarif * m3_bulan
                $qty = $this->bcRound($m3Exact, 4);
                $itemTotal = $this->bcRound(bcmul($tarif, $m3Exact, self::SCALE), 2);
            } else {
                $itemTotal = $this->bcRound(bcmul($qty, $tarif, self::SCALE), 2);
            }

            $totalBiayaBulan = bcadd($totalBiayaBulan, $itemTotal, 2);

            $resolvedItems[] = [
                'kategori' => $kategori,
                'nama' => $nama,
                'qty' => $this->bcRound($qty, 4),
                'tarif' => $this->bcRound($tarif, 2),
                'basis' => $basis,
                'total' => $itemTotal,
                'is_manual_override' => $isManualOverride,
                'penerima_fee' => $item['penerima_fee'] ?? null,
                'meta_json' => $meta ?: null,
                'sort_order' => (int) ($item['sort_order'] ?? $index),
            ];
        }

        // 7. UNTUNG BERSIH / bulan (di Excel berlabel "SAVING untuk PT. BMS") = margin_kotor_bulan - total_biaya_bulan
        $untungBersihBulan = bcsub($marginKotorBulan, $totalBiayaBulan, 2);

        // Margin % = untung_bersih / omzet * 100
        $marginPersen = bccomp($biayaCngKlienBulan, '0', 2) > 0
            ? $this->bcRound(bcmul(bcdiv($untungBersihBulan, $biayaCngKlienBulan, self::SCALE), '100', self::SCALE), 4)
            : '0.0000';

        // 8 & 9. Penghematan Klien (hanya mode fuel; bisa negatif!)
        $penghematanKlienBulan = null;
        $penghematanKlienPersen = null;
        if ($mode === Quotation::MODE_FUEL && $biayaBbmSekarang !== null) {
            $penghematanKlienBulan = bcsub($biayaBbmSekarang, $biayaCngKlienBulan, 2);
            $penghematanKlienPersen = bccomp($biayaBbmSekarang, '0', 2) > 0
                ? $this->bcRound(bcmul(bcdiv($penghematanKlienBulan, $biayaBbmSekarang, self::SCALE), '100', self::SCALE), 4)
                : '0.0000';
        }

        // 10. Kebutuhan per jam = m3_bulan / 30 / jam_operasi (default 8; RS bisa 24)
        $pembagiJam = bcmul($hariOperasi, $jamOperasi, self::SCALE);
        $m3PerJam = bccomp($pembagiJam, '0', self::SCALE) > 0
            ? $this->bcRound(bcdiv($m3Exact, $pembagiJam, self::SCALE), 4)
            : '0.0000';

        // 11. Harga jual break-even (Rp/m3 saat untung bersih = 0)
        // margin_kotor = total_biaya
        // (harga_jual_rp_m3 * faktor_harga - (harga_beli + hpp) * kurs) * mmbtu = total_biaya
        // harga_jual_rp_m3 = ((harga_beli + hpp) * kurs + total_biaya / mmbtu) / faktor_harga
        $breakevenRpM3 = '0.00';
        if (bccomp($mmbtuExact, '0', self::SCALE) > 0 && bccomp($faktorHarga, '0', self::SCALE) > 0) {
            $biayaGasPerMmbtuRp = bcmul(bcadd($hargaBeliUsd, $hppUsd, self::SCALE), $kursUsd, self::SCALE);
            $opexPerMmbtuRp = bcdiv($totalBiayaBulan, $mmbtuExact, self::SCALE);
            $beRpMmbtu = bcadd($biayaGasPerMmbtuRp, $opexPerMmbtuRp, self::SCALE);
            $breakevenRpM3 = $this->bcRound(bcdiv($beRpMmbtu, $faktorHarga, self::SCALE), 2);
        }

        // Harga beli ekuivalen Rp/m3 (seperti di kanan baris Harga Beli Excel)
        $hargaBeliRpM3 = bccomp($faktorHarga, '0', self::SCALE) > 0
            ? $this->bcRound(bcdiv(bcmul($hargaBeliUsd, $kursUsd, self::SCALE), $faktorHarga, self::SCALE), 2)
            : '0.00';

        return [
            'input_mode' => $mode,
            'calc_mmbtu_bulan' => $this->bcRound($mmbtuExact, 6),
            'calc_m3_bulan' => $this->bcRound($m3Exact, 6),
            'calc_m3_per_jam' => $m3PerJam,
            'calc_harga_jual_usd_mmbtu' => $this->bcRound($hargaJualUsdExact, 6),
            'calc_harga_jual_rp_mmbtu' => $this->bcRound($hargaJualRpMmbtuExact, 2),
            'calc_margin_usd_mmbtu' => $this->bcRound($marginUsdExact, 6),
            'calc_margin_rp_mmbtu' => $this->bcRound($marginRpMmbtuExact, 2),
            'calc_harga_beli_rp_m3' => $hargaBeliRpM3,
            'calc_biaya_cng_klien_bulan' => $biayaCngKlienBulan,
            'calc_margin_kotor_bulan' => $marginKotorBulan,
            'calc_total_biaya_bulan' => $totalBiayaBulan,
            'calc_untung_bersih_bulan' => $untungBersihBulan,
            'calc_margin_persen' => $marginPersen,
            'calc_biaya_bbm_sekarang_bulan' => $biayaBbmSekarang,
            'calc_penghematan_klien_bulan' => $penghematanKlienBulan,
            'calc_penghematan_klien_persen' => $penghematanKlienPersen,
            'calc_breakeven_rp_m3' => $breakevenRpM3,
            'solar_calculation' => $solarCalc,
            'cost_items' => $resolvedItems,
        ];
    }

    /**
     * Hitung ulang model Quotation beserta item biayanya dan terapkan hasil ke model (tanpa save).
     */
    public function calculateForQuotation(Quotation $quotation, ?array $costItemsOverride = null): array
    {
        $btuPerUnit = '0';
        if ($quotation->input_mode === Quotation::MODE_FUEL) {
            $fuel = $quotation->relationLoaded('fuelReference')
                ? $quotation->fuelReference
                : FuelReference::find($quotation->fuel_reference_id);
            $btuPerUnit = $fuel ? (string) $fuel->btu_per_unit : '0';
        }

        $input = [
            'input_mode' => $quotation->input_mode,
            'fuel_volume_bulan' => $quotation->fuel_volume_bulan,
            'btu_per_unit' => $btuPerUnit,
            'fuel_harga_satuan' => $quotation->fuel_harga_satuan,
            'cng_m3_input' => $quotation->cng_m3_input,
            'harga_jual_rp_m3' => $quotation->harga_jual_rp_m3,
            'kurs_usd' => $quotation->kurs_usd,
            'harga_beli_usd_mmbtu' => $quotation->harga_beli_usd_mmbtu,
            'hpp_usd_mmbtu' => $quotation->hpp_usd_mmbtu,
            'faktor_volume' => $quotation->faktor_volume,
            'faktor_harga' => $quotation->faktor_harga,
            'jam_operasi_hari' => $quotation->jam_operasi_hari,
            'hari_operasi_bulan' => $quotation->hari_operasi_bulan,
            'jarak_km' => $quotation->jarak_km,
            'solar_mode' => $quotation->solar_mode,
            'solar_km_per_liter' => $quotation->solar_km_per_liter,
            'solar_harga_liter' => $quotation->solar_harga_liter,
            'solar_uang_makan' => $quotation->solar_uang_makan,
            'solar_hari' => $quotation->solar_hari,
            'solar_jumlah_unit' => $quotation->solar_jumlah_unit,
            'solar_tarif_harian' => $quotation->solar_tarif_harian,
            'sync_solar_item' => true,
        ];

        $items = $costItemsOverride ?? $quotation->costItems->map(fn (QuotationCostItem $i) => [
            'kategori' => $i->kategori,
            'nama' => $i->nama,
            'qty' => $i->qty,
            'tarif' => $i->tarif,
            'basis' => $i->basis,
            'total' => $i->total,
            'is_manual_override' => $i->is_manual_override,
            'penerima_fee' => $i->penerima_fee,
            'meta_json' => $i->meta_json,
            'sort_order' => $i->sort_order,
        ])->all();

        return $this->calculate($input, $items);
    }

    /**
     * Terapkan hasil calculate() ke atribut Quotation.
     */
    public function applyToQuotation(Quotation $quotation, array $result): void
    {
        $quotation->fill([
            'calc_mmbtu_bulan' => $result['calc_mmbtu_bulan'],
            'calc_m3_bulan' => $result['calc_m3_bulan'],
            'calc_m3_per_jam' => $result['calc_m3_per_jam'],
            'calc_harga_jual_usd_mmbtu' => $result['calc_harga_jual_usd_mmbtu'],
            'calc_harga_jual_rp_mmbtu' => $result['calc_harga_jual_rp_mmbtu'],
            'calc_margin_usd_mmbtu' => $result['calc_margin_usd_mmbtu'],
            'calc_margin_rp_mmbtu' => $result['calc_margin_rp_mmbtu'],
            'calc_biaya_cng_klien_bulan' => $result['calc_biaya_cng_klien_bulan'],
            'calc_margin_kotor_bulan' => $result['calc_margin_kotor_bulan'],
            'calc_total_biaya_bulan' => $result['calc_total_biaya_bulan'],
            'calc_untung_bersih_bulan' => $result['calc_untung_bersih_bulan'],
            'calc_margin_persen' => $result['calc_margin_persen'],
            'calc_biaya_bbm_sekarang_bulan' => $result['calc_biaya_bbm_sekarang_bulan'],
            'calc_penghematan_klien_bulan' => $result['calc_penghematan_klien_bulan'],
            'calc_penghematan_klien_persen' => $result['calc_penghematan_klien_persen'],
            'calc_breakeven_rp_m3' => $result['calc_breakeven_rp_m3'],
        ]);
    }

    /**
     * Tabel sensitivitas sederhana untuk 3 variabel kunci: Kurs USD, Harga Beli Gas, dan Volume Pemakaian.
     */
    public function sensitivityAnalysis(Quotation $quotation): array
    {
        $fuel = $quotation->fuelReference;
        $baseInput = [
            'input_mode' => $quotation->input_mode,
            'fuel_volume_bulan' => (string) $quotation->fuel_volume_bulan,
            'btu_per_unit' => $fuel ? (string) $fuel->btu_per_unit : '0',
            'fuel_harga_satuan' => (string) $quotation->fuel_harga_satuan,
            'cng_m3_input' => (string) $quotation->cng_m3_input,
            'harga_jual_rp_m3' => (string) $quotation->harga_jual_rp_m3,
            'kurs_usd' => (string) $quotation->kurs_usd,
            'harga_beli_usd_mmbtu' => (string) $quotation->harga_beli_usd_mmbtu,
            'hpp_usd_mmbtu' => (string) $quotation->hpp_usd_mmbtu,
            'faktor_volume' => (string) $quotation->faktor_volume,
            'faktor_harga' => (string) $quotation->faktor_harga,
            'jam_operasi_hari' => (string) $quotation->jam_operasi_hari,
            'hari_operasi_bulan' => (string) $quotation->hari_operasi_bulan,
            'jarak_km' => (string) $quotation->jarak_km,
            'solar_mode' => $quotation->solar_mode,
            'solar_km_per_liter' => (string) $quotation->solar_km_per_liter,
            'solar_harga_liter' => (string) $quotation->solar_harga_liter,
            'solar_uang_makan' => (string) $quotation->solar_uang_makan,
            'solar_hari' => (string) $quotation->solar_hari,
            'solar_jumlah_unit' => (string) $quotation->solar_jumlah_unit,
            'solar_tarif_harian' => (string) $quotation->solar_tarif_harian,
            'sync_solar_item' => false,
        ];

        $costItems = $quotation->costItems->map(fn (QuotationCostItem $i) => [
            'kategori' => $i->kategori,
            'nama' => $i->nama,
            'qty' => (string) $i->qty,
            'tarif' => (string) $i->tarif,
            'basis' => $i->basis,
            'total' => (string) $i->total,
            'is_manual_override' => $i->is_manual_override,
            'penerima_fee' => $i->penerima_fee,
            'meta_json' => $i->meta_json,
        ])->all();

        // 1. Sensitivitas Kurs USD (-10%, -5%, Basis, +5%, +10%)
        $kursRows = [];
        foreach ([-10, -5, 0, 5, 10] as $deltaPct) {
            $factor = bcadd('1', bcdiv((string) $deltaPct, '100', self::SCALE), self::SCALE);
            $input = $baseInput;
            $input['kurs_usd'] = $this->bcRound(bcmul($baseInput['kurs_usd'], $factor, self::SCALE), 2);
            $res = $this->calculate($input, $costItems);
            $kursRows[] = [
                'label' => $deltaPct === 0 ? 'Basis (0%)' : ($deltaPct > 0 ? "+{$deltaPct}%" : "{$deltaPct}%"),
                'is_base' => $deltaPct === 0,
                'parameter' => $input['kurs_usd'],
                'harga_jual_usd' => $res['calc_harga_jual_usd_mmbtu'],
                'omzet' => $res['calc_biaya_cng_klien_bulan'],
                'untung' => $res['calc_untung_bersih_bulan'],
                'margin_persen' => $res['calc_margin_persen'],
            ];
        }

        // 2. Sensitivitas Harga Beli Gas (-1,00, -0,50, Basis, +0,50, +1,00 USD/MMBTU)
        $beliRows = [];
        foreach (['-1.00', '-0.50', '0.00', '0.50', '1.00'] as $deltaUsd) {
            $input = $baseInput;
            $newBeli = bcadd($baseInput['harga_beli_usd_mmbtu'], $deltaUsd, 4);
            if (bccomp($newBeli, '0', 4) < 0) {
                $newBeli = '0.0000';
            }
            $input['harga_beli_usd_mmbtu'] = $newBeli;
            $res = $this->calculate($input, $costItems);
            $isBase = bccomp($deltaUsd, '0', 2) === 0;
            $beliRows[] = [
                'label' => $isBase ? 'Basis (0)' : ((float) $deltaUsd > 0 ? '+US$ ' . num_id($deltaUsd, 2) : '-US$ ' . num_id(abs((float) $deltaUsd), 2)),
                'is_base' => $isBase,
                'parameter' => $newBeli,
                'margin_usd' => $res['calc_margin_usd_mmbtu'],
                'margin_kotor' => $res['calc_margin_kotor_bulan'],
                'untung' => $res['calc_untung_bersih_bulan'],
                'margin_persen' => $res['calc_margin_persen'],
            ];
        }

        // 3. Sensitivitas Volume Pemakaian (-20%, -10%, Basis, +10%, +20%)
        $volRows = [];
        foreach ([-20, -10, 0, 10, 20] as $deltaPct) {
            $factor = bcadd('1', bcdiv((string) $deltaPct, '100', self::SCALE), self::SCALE);
            $input = $baseInput;
            if ($quotation->input_mode === Quotation::MODE_FUEL) {
                $input['fuel_volume_bulan'] = $this->bcRound(bcmul($baseInput['fuel_volume_bulan'], $factor, self::SCALE), 4);
            } else {
                $input['cng_m3_input'] = $this->bcRound(bcmul($baseInput['cng_m3_input'], $factor, self::SCALE), 4);
            }
            $res = $this->calculate($input, $costItems);
            $volRows[] = [
                'label' => $deltaPct === 0 ? 'Basis (0%)' : ($deltaPct > 0 ? "+{$deltaPct}%" : "{$deltaPct}%"),
                'is_base' => $deltaPct === 0,
                'm3_bulan' => $res['calc_m3_bulan'],
                'mmbtu_bulan' => $res['calc_mmbtu_bulan'],
                'omzet' => $res['calc_biaya_cng_klien_bulan'],
                'total_biaya' => $res['calc_total_biaya_bulan'],
                'untung' => $res['calc_untung_bersih_bulan'],
                'margin_persen' => $res['calc_margin_persen'],
            ];
        }

        return [
            'kurs' => $kursRows,
            'harga_beli' => $beliRows,
            'volume' => $volRows,
            'recommended_prs' => PrsTariff::recommendForHourlyM3((float) $quotation->calc_m3_per_jam),
        ];
    }
}
