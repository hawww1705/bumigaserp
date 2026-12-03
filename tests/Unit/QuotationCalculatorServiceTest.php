<?php

namespace Tests\Unit;

use App\Models\Quotation;
use App\Models\QuotationCostItem;
use App\Services\QuotationCalculatorService;
use PHPUnit\Framework\TestCase;

class QuotationCalculatorServiceTest extends TestCase
{
    private QuotationCalculatorService $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new QuotationCalculatorService();
    }

    public function test_kasus_1_rs_wongsonegoro_semarang_matches_excel_within_one_cent(): void
    {
        $input = [
            'input_mode' => Quotation::MODE_FUEL,
            'fuel_volume_bulan' => 3600, // 7*4*50 + 11*4*50
            'btu_per_unit' => 44176,     // LPG BTU/kg
            'fuel_harga_satuan' => 22000,
            'faktor_volume' => 27.84,
            'faktor_harga' => 27.75,
            'kurs_usd' => 19000,
            'harga_jual_rp_m3' => 12735,
            'harga_beli_usd_mmbtu' => 11,
            'hpp_usd_mmbtu' => 0,
            'jam_operasi_hari' => 24,
            'hari_operasi_bulan' => 30,
            'solar_mode' => 'manual',
            'solar_hari' => 30,
            'solar_tarif_harian' => 150000,
            'sync_solar_item' => true,
        ];

        $costItems = [
            ['kategori' => 'prs', 'nama' => 'PRS 100 m3/jam', 'qty' => 1, 'tarif' => 6500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
            ['kategori' => 'operator', 'nama' => 'Gaji Operator', 'qty' => 1, 'tarif' => 2500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
            ['kategori' => 'sewa_cradle', 'nama' => 'Sewa Cradle 5 FT', 'qty' => 1, 'tarif' => 5500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
            ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase', 'qty' => 30, 'tarif' => 150000, 'basis' => QuotationCostItem::BASIS_PER_HARI],
            ['kategori' => 'fee', 'nama' => 'Fee 200/m3', 'qty' => 1, 'tarif' => 200, 'basis' => QuotationCostItem::BASIS_PER_M3],
        ];

        $res = $this->calculator->calculate($input, $costItems);

        $this->assertEqualsWithDelta(159.0336, (float) $res['calc_mmbtu_bulan'], 0.0001);
        $this->assertEqualsWithDelta(4427.495424, (float) $res['calc_m3_bulan'], 0.0001);
        $this->assertEqualsWithDelta(18.5998, (float) $res['calc_harga_jual_usd_mmbtu'], 0.0001);
        $this->assertEqualsWithDelta(79200000.00, (float) $res['calc_biaya_bbm_sekarang_bulan'], 0.01);
        $this->assertEqualsWithDelta(56201877.86, (float) $res['calc_biaya_cng_klien_bulan'], 0.01);
        $this->assertEqualsWithDelta(22963855.46, (float) $res['calc_margin_kotor_bulan'], 0.01);
        $this->assertEqualsWithDelta(19885499.08, (float) $res['calc_total_biaya_bulan'], 0.01);
        $this->assertEqualsWithDelta(3078356.38, (float) $res['calc_untung_bersih_bulan'], 0.01);
        $this->assertEqualsWithDelta(5.48, (float) $res['calc_margin_persen'], 0.01);
        $this->assertEqualsWithDelta(22998122.14, (float) $res['calc_penghematan_klien_bulan'], 0.01);

        // Kebutuhan per jam untuk RS (24 jam x 30 hari = 720 jam)
        $this->assertEqualsWithDelta(4427.495424 / 720, (float) $res['calc_m3_per_jam'], 0.01);

        // Verifikasi break-even (untung bersih = 0 saat harga jual = break-even)
        $beInput = $input;
        $beInput['harga_jual_rp_m3'] = (float) $res['calc_breakeven_rp_m3'];
        $beRes = $this->calculator->calculate($beInput, $costItems);
        $this->assertEqualsWithDelta(0.00, (float) $beRes['calc_untung_bersih_bulan'], 50.0);
    }

    public function test_kasus_2_garmen_palur_matches_excel_within_one_cent(): void
    {
        $input = [
            'input_mode' => Quotation::MODE_CNG_DIRECT,
            'cng_m3_input' => 100000,
            'faktor_volume' => 27.85,
            'faktor_harga' => 28.00,
            'kurs_usd' => 20000,
            'harga_jual_rp_m3' => 10000,
            'harga_beli_usd_mmbtu' => 8.55,
            'hpp_usd_mmbtu' => 0,
            'jam_operasi_hari' => 8,
            'hari_operasi_bulan' => 30,
            'jarak_km' => 250,
            'solar_mode' => 'otomatis',
            'solar_km_per_liter' => 5,
            'solar_harga_liter' => 6800,
            'solar_uang_makan' => 250000,
            'solar_hari' => 30,
            'solar_jumlah_unit' => 4,
            'sync_solar_item' => true,
        ];

        $costItems = [
            ['kategori' => 'prs', 'nama' => 'PRS 500 m3/jam', 'qty' => 1, 'tarif' => 12500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
            ['kategori' => 'sewa_gtm', 'nama' => 'GTM 10 FT 5 Unit', 'qty' => 5, 'tarif' => 27500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
            ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase', 'qty' => 1, 'tarif' => 0, 'basis' => QuotationCostItem::BASIS_PER_RIT],
            ['kategori' => 'toll', 'nama' => 'Toll', 'qty' => 15, 'tarif' => 500000, 'basis' => QuotationCostItem::BASIS_PER_RIT],
            ['kategori' => 'fee', 'nama' => 'Fee 100/m3', 'qty' => 1, 'tarif' => 100, 'basis' => QuotationCostItem::BASIS_PER_M3],
        ];

        $res = $this->calculator->calculate($input, $costItems);

        $this->assertEqualsWithDelta(3590.6643, (float) $res['calc_mmbtu_bulan'], 0.0001);
        $this->assertEqualsWithDelta(100000.00, (float) $res['calc_m3_bulan'], 0.01);
        $this->assertEqualsWithDelta(14.0000, (float) $res['calc_harga_jual_usd_mmbtu'], 0.0001);
        $this->assertEqualsWithDelta(1005385996.41, (float) $res['calc_biaya_cng_klien_bulan'], 0.01);
        $this->assertEqualsWithDelta(391382405.75, (float) $res['calc_margin_kotor_bulan'], 0.01);
        $this->assertEqualsWithDelta(111600000.00, (float) $res['solar_calculation']['total'], 0.01);
        $this->assertEqualsWithDelta(279100000.00, (float) $res['calc_total_biaya_bulan'], 0.01);
        $this->assertEqualsWithDelta(112282405.75, (float) $res['calc_untung_bersih_bulan'], 0.01);
        $this->assertEqualsWithDelta(11.17, (float) $res['calc_margin_persen'], 0.01);
        $this->assertNull($res['calc_penghematan_klien_bulan']);

        // Kebutuhan per jam = 100.000 / 30 / 8 = 416.6667 m3/jam -> masuk kelas PRS 500 m3/jam
        $this->assertEqualsWithDelta(416.6667, (float) $res['calc_m3_per_jam'], 0.001);
    }

    public function test_negative_client_savings_is_preserved_not_clamped(): void
    {
        $res = $this->calculator->calculate([
            'input_mode' => Quotation::MODE_FUEL,
            'fuel_volume_bulan' => 100,       // 100 ton batu bara
            'btu_per_unit' => 19546000,       // Batu bara BTU/ton
            'fuel_harga_satuan' => 1650000,   // Rp 165 jt/bln
            'faktor_volume' => 27.85,
            'faktor_harga' => 27.85,
            'kurs_usd' => 19500,
            'harga_jual_rp_m3' => 10500,
            'harga_beli_usd_mmbtu' => 9.0,
            'hpp_usd_mmbtu' => 0,
        ], []);

        $this->assertLessThan(0, (float) $res['calc_penghematan_klien_bulan']);
        $this->assertLessThan(0, (float) $res['calc_penghematan_klien_persen']);
    }
}
