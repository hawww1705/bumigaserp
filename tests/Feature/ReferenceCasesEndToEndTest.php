<?php

namespace Tests\Feature;

use App\Models\FuelReference;
use App\Models\Prospect;
use App\Models\PrsTariff;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferenceCasesEndToEndTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_produces_exact_reference_numbers_for_case_1_and_case_2(): void
    {
        $this->seed(DatabaseSeeder::class);

        $wongsonegoro = Quotation::query()->where('nomor', 'QUO-202612-0001')->firstOrFail();
        $this->assertEqualsWithDelta(159.0336, (float) $wongsonegoro->calc_mmbtu_bulan, 0.0001);
        $this->assertEqualsWithDelta(4427.495424, (float) $wongsonegoro->calc_m3_bulan, 0.0001);
        $this->assertEqualsWithDelta(18.5998, (float) $wongsonegoro->calc_harga_jual_usd_mmbtu, 0.0001);
        $this->assertEqualsWithDelta(56201877.86, (float) $wongsonegoro->calc_biaya_cng_klien_bulan, 0.01);
        $this->assertEqualsWithDelta(22963855.46, (float) $wongsonegoro->calc_margin_kotor_bulan, 0.01);
        $this->assertEqualsWithDelta(19885499.08, (float) $wongsonegoro->calc_total_biaya_bulan, 0.01);
        $this->assertEqualsWithDelta(3078356.38, (float) $wongsonegoro->calc_untung_bersih_bulan, 0.01);
        $this->assertEqualsWithDelta(5.48, (float) $wongsonegoro->calc_margin_persen, 0.01);
        $this->assertEqualsWithDelta(22998122.14, (float) $wongsonegoro->calc_penghematan_klien_bulan, 0.01);

        $palur = Quotation::query()->where('nomor', 'QUO-202612-0002')->firstOrFail();
        $this->assertEqualsWithDelta(3590.6643, (float) $palur->calc_mmbtu_bulan, 0.0001);
        $this->assertEqualsWithDelta(14.0000, (float) $palur->calc_harga_jual_usd_mmbtu, 0.0001);
        $this->assertEqualsWithDelta(1005385996.41, (float) $palur->calc_biaya_cng_klien_bulan, 0.01);
        $this->assertEqualsWithDelta(391382405.75, (float) $palur->calc_margin_kotor_bulan, 0.01);
        $this->assertEqualsWithDelta(279100000.00, (float) $palur->calc_total_biaya_bulan, 0.01);
        $this->assertEqualsWithDelta(112282405.75, (float) $palur->calc_untung_bersih_bulan, 0.01);
        $this->assertEqualsWithDelta(11.17, (float) $palur->calc_margin_persen, 0.01);

        // Semua 8 status terwakili oleh seeder demo
        foreach (array_keys(Quotation::STATUSES) as $status) {
            $this->assertTrue(
                Quotation::query()->where('status', $status)->exists(),
                "Seeder demo harus memiliki minimal 1 penawaran berstatus '{$status}'."
            );
        }
    }

    public function test_http_store_calculates_case_1_and_case_2_authoritatively_on_server(): void
    {
        $this->seed(MasterDataSeeder::class);

        $marketing = User::query()->where('email', 'roma@bumigas.local')->firstOrFail();
        $lpg = FuelReference::query()->where('code', 'lpg')->firstOrFail();
        $prs100 = PrsTariff::query()->where('kapasitas_m3_jam', 100)->firstOrFail();
        $prs500 = PrsTariff::query()->where('kapasitas_m3_jam', 500)->firstOrFail();

        $prospect = Prospect::query()->create([
            'nama' => 'RS Uji Wongsonegoro',
            'kota' => 'Semarang',
            'created_by' => $marketing->id,
        ]);

        // Submit Kasus 1 via HTTP POST (bahkan dengan total palsu dari client -> server harus hitung ulang!)
        $resp1 = $this->actingAs($marketing)->post(route('quotations.store'), [
            'prospect_id' => $prospect->id,
            'judul' => 'Uji HTTP FS RS. Wongsonegoro',
            'input_mode' => 'fuel',
            'fuel_reference_id' => $lpg->id,
            'fuel_volume_bulan' => 3600,
            'fuel_harga_satuan' => 22000,
            'harga_jual_rp_m3' => 12735,
            'kurs_usd' => 19000,
            'harga_beli_usd_mmbtu' => 11,
            'hpp_usd_mmbtu' => 0,
            'faktor_volume' => 27.84,
            'faktor_harga' => 27.75,
            'jam_operasi_hari' => 24,
            'hari_operasi_bulan' => 30,
            'prs_tariff_id' => $prs100->id,
            'solar_mode' => 'manual',
            'solar_hari' => 30,
            'solar_tarif_harian' => 150000,
            'cost_items' => [
                ['kategori' => 'prs', 'nama' => 'PRS 100', 'qty' => 1, 'tarif' => 6500000, 'basis' => 'per_bulan', 'total' => 999],
                ['kategori' => 'operator', 'nama' => 'Operator', 'qty' => 1, 'tarif' => 2500000, 'basis' => 'per_bulan', 'total' => 999],
                ['kategori' => 'sewa_cradle', 'nama' => 'Cradle 5FT', 'qty' => 1, 'tarif' => 5500000, 'basis' => 'per_bulan', 'total' => 999],
                ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase', 'qty' => 30, 'tarif' => 150000, 'basis' => 'per_hari', 'total' => 999],
                ['kategori' => 'fee', 'nama' => 'Fee 200/m3', 'qty' => 1, 'tarif' => 200, 'basis' => 'per_m3', 'total' => 999],
            ],
        ]);

        $resp1->assertRedirect();
        $q1 = Quotation::query()->where('judul', 'Uji HTTP FS RS. Wongsonegoro')->firstOrFail();
        $this->assertEqualsWithDelta(56201877.86, (float) $q1->calc_biaya_cng_klien_bulan, 0.01);
        $this->assertEqualsWithDelta(19885499.08, (float) $q1->calc_total_biaya_bulan, 0.01);
        $this->assertEqualsWithDelta(3078356.38, (float) $q1->calc_untung_bersih_bulan, 0.01);
        $this->assertEqualsWithDelta(22998122.14, (float) $q1->calc_penghematan_klien_bulan, 0.01);

        // Submit Kasus 2 via HTTP POST
        $resp2 = $this->actingAs($marketing)->post(route('quotations.store'), [
            'prospect_id' => $prospect->id,
            'judul' => 'Uji HTTP Garmen Palur',
            'jarak_km' => 250,
            'jarak_source' => 'manual',
            'input_mode' => 'cng_direct',
            'cng_m3_input' => 100000,
            'harga_jual_rp_m3' => 10000,
            'kurs_usd' => 20000,
            'harga_beli_usd_mmbtu' => 8.55,
            'hpp_usd_mmbtu' => 0,
            'faktor_volume' => 27.85,
            'faktor_harga' => 28,
            'jam_operasi_hari' => 8,
            'hari_operasi_bulan' => 30,
            'prs_tariff_id' => $prs500->id,
            'solar_mode' => 'otomatis',
            'solar_km_per_liter' => 5,
            'solar_harga_liter' => 6800,
            'solar_uang_makan' => 250000,
            'solar_hari' => 30,
            'solar_jumlah_unit' => 4,
            'cost_items' => [
                ['kategori' => 'prs', 'nama' => 'PRS 500', 'qty' => 1, 'tarif' => 12500000, 'basis' => 'per_bulan'],
                ['kategori' => 'sewa_gtm', 'nama' => 'GTM 10 FT', 'qty' => 5, 'tarif' => 27500000, 'basis' => 'per_bulan'],
                ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase', 'qty' => 1, 'tarif' => 0, 'basis' => 'per_rit'],
                ['kategori' => 'toll', 'nama' => 'Toll', 'qty' => 15, 'tarif' => 500000, 'basis' => 'per_rit'],
                ['kategori' => 'fee', 'nama' => 'Fee 100/m3', 'qty' => 1, 'tarif' => 100, 'basis' => 'per_m3'],
            ],
        ]);

        $resp2->assertRedirect();
        $q2 = Quotation::query()->where('judul', 'Uji HTTP Garmen Palur')->firstOrFail();
        $this->assertEqualsWithDelta(1005385996.41, (float) $q2->calc_biaya_cng_klien_bulan, 0.01);
        $this->assertEqualsWithDelta(391382405.75, (float) $q2->calc_margin_kotor_bulan, 0.01);
        $this->assertEqualsWithDelta(279100000.00, (float) $q2->calc_total_biaya_bulan, 0.01);
        $this->assertEqualsWithDelta(112282405.75, (float) $q2->calc_untung_bersih_bulan, 0.01);
    }
}
