<?php

namespace Database\Seeders;

use App\Domain\QuotationStateMachine;
use App\Models\FuelReference;
use App\Models\Prospect;
use App\Models\PrsTariff;
use App\Models\Quotation;
use App\Models\QuotationCostItem;
use App\Models\User;
use App\Services\QuotationCalculatorService;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Quotation::query()->exists()) {
            return;
        }

        $calculator = app(QuotationCalculatorService::class);
        $stateMachine = app(QuotationStateMachine::class);

        $roma = User::query()->where('email', 'roma@bumigas.local')->firstOrFail();
        $rina = User::query()->where('email', 'rina@bumigas.local')->firstOrFail();
        $naning = User::query()->where('email', 'naning@bumigas.local')->firstOrFail();
        $gavin = User::query()->where('email', 'gavin@bumigas.local')->firstOrFail();

        $lpg = FuelReference::query()->where('code', 'lpg')->firstOrFail();
        $solar = FuelReference::query()->where('code', 'solar')->firstOrFail();
        $batuBara = FuelReference::query()->where('code', 'batu_bara')->firstOrFail();

        $prs100 = PrsTariff::query()->where('kapasitas_m3_jam', 100)->firstOrFail();
        $prs250 = PrsTariff::query()->where('kapasitas_m3_jam', 250)->firstOrFail();
        $prs500 = PrsTariff::query()->where('kapasitas_m3_jam', 500)->firstOrFail();

        // =========================================================================
        // KASUS ACUAN 1: FS RS. WONGSONEGORO SEMARANG (Status: menunggu_manajemen)
        // =========================================================================
        $pWongsonegoro = Prospect::query()->create([
            'nama' => 'RSUD K.R.M.T. Wongsonegoro Semarang',
            'bidang_usaha' => 'Rumah Sakit / Layanan Kesehatan',
            'kota' => 'Semarang',
            'alamat' => 'Jl. Fatmawati No. 1, Mangunharjo, Tembalang, Semarang',
            'lat' => -7.0339400,
            'lng' => 110.4660100,
            'kontak_pic' => 'Bagian Instalasi & Sarpras (Demo)',
            'no_wa' => '0812-0000-0001',
            'created_by' => $roma->id,
        ]);

        $q1 = $this->createQuotationWithCosts(
            $calculator,
            $stateMachine,
            $roma,
            [
                'nomor' => 'QUO-202612-0001',
                'prospect_id' => $pWongsonegoro->id,
                'judul' => 'FS RS. WONGSONEGORO SEMARANG',
                'lokasi_alamat' => $pWongsonegoro->alamat,
                'lokasi_kota' => $pWongsonegoro->kota,
                'lokasi_lat' => $pWongsonegoro->lat,
                'lokasi_lng' => $pWongsonegoro->lng,
                'jarak_km' => 11.50,
                'jarak_source' => 'manual',
                'input_mode' => Quotation::MODE_FUEL,
                'fuel_reference_id' => $lpg->id,
                'fuel_volume_bulan' => 3600,
                'fuel_volume_detail' => '7 tbg/minggu x 4 x 50 kg + 11 tbg/minggu x 4 x 50 kg = 3.600 kg/bulan',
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
                'catatan_marketing' => 'Konversi dapur gizi & laundry rumah sakit dari tabung LPG 50 kg ke CNG. Operasi 24 jam.',
            ],
            [
                ['kategori' => 'prs', 'nama' => 'Biaya PRS per bulan (100 m3/jam) include gas meter', 'qty' => 1, 'tarif' => 6500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'operator', 'nama' => 'Gaji Operator', 'qty' => 1, 'tarif' => 2500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'sewa_cradle', 'nama' => 'Sewa Cradle 5 FT', 'qty' => 1, 'tarif' => 5500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase (Harian Rp 150.000 x 30 hari)', 'qty' => 30, 'tarif' => 150000, 'basis' => QuotationCostItem::BASIS_PER_HARI, 'meta_json' => ['use_quotation_solar' => true]],
                ['kategori' => 'fee', 'nama' => 'Fee Rp 200/m3', 'qty' => 1, 'tarif' => 200, 'basis' => QuotationCostItem::BASIS_PER_M3, 'penerima_fee' => 'Referral RS'],
            ]
        );
        $q1 = $stateMachine->submit($q1, $roma, 'Mengajukan FS RS. Wongsonegoro Semarang sesuai survei lapangan.');
        $q1 = $stateMachine->financeApprove($q1, $naning, 'Perhitungan margin 5,48% dan penghematan klien 29,04% terverifikasi sesuai Excel.', true);

        // =========================================================================
        // KASUS ACUAN 2: GARMEN PALUR (Status: disetujui)
        // =========================================================================
        $pPalur = Prospect::query()->create([
            'nama' => 'GARMEN PALUR',
            'bidang_usaha' => 'Industri Tekstil & Garmen',
            'kota' => 'Karanganyar / Solo',
            'alamat' => 'Kawasan Industri Palur, Jaten, Karanganyar, Jawa Tengah',
            'lat' => -7.5681200,
            'lng' => 110.8758400,
            'kontak_pic' => 'Manajer Utility Pabrik (Demo)',
            'no_wa' => '0812-0000-0002',
            'created_by' => $roma->id,
        ]);

        $q2 = $this->createQuotationWithCosts(
            $calculator,
            $stateMachine,
            $roma,
            [
                'nomor' => 'QUO-202612-0002',
                'prospect_id' => $pPalur->id,
                'judul' => 'Penawaran Suplai CNG 100.000 m3 — GARMEN PALUR',
                'lokasi_alamat' => $pPalur->alamat,
                'lokasi_kota' => $pPalur->kota,
                'lokasi_lat' => $pPalur->lat,
                'lokasi_lng' => $pPalur->lng,
                'jarak_km' => 250.00,
                'jarak_source' => 'manual',
                'input_mode' => Quotation::MODE_CNG_DIRECT,
                'cng_m3_input' => 100000,
                'harga_jual_rp_m3' => 10000,
                'kurs_usd' => 20000,
                'harga_beli_usd_mmbtu' => 8.55,
                'hpp_usd_mmbtu' => 0,
                'faktor_volume' => 27.85,
                'faktor_harga' => 28.00,
                'jam_operasi_hari' => 8,
                'hari_operasi_bulan' => 30,
                'prs_tariff_id' => $prs500->id,
                'solar_mode' => 'otomatis',
                'solar_km_per_liter' => 5,
                'solar_harga_liter' => 6800,
                'solar_uang_makan' => 250000,
                'solar_hari' => 30,
                'solar_jumlah_unit' => 4,
                'catatan_marketing' => 'Estimasi Maps Semarang-Palur ~241 km; memakai jarak konservatif 250 km sesuai lembar kerja Excel.',
            ],
            [
                ['kategori' => 'prs', 'nama' => 'Biaya PRS per bulan (500 m3/jam) include gas meter', 'qty' => 1, 'tarif' => 12500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'sewa_gtm', 'nama' => 'GTM 10 FT 5 Unit @27.500.000', 'qty' => 5, 'tarif' => 27500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase (4 unit x 30 hari)', 'qty' => 120, 'tarif' => 930000, 'basis' => QuotationCostItem::BASIS_PER_RIT, 'meta_json' => ['use_quotation_solar' => true]],
                ['kategori' => 'toll', 'nama' => 'Toll (15 rit x Rp 500.000)', 'qty' => 15, 'tarif' => 500000, 'basis' => QuotationCostItem::BASIS_PER_RIT],
                ['kategori' => 'fee', 'nama' => 'Fee Rp 100/m3', 'qty' => 1, 'tarif' => 100, 'basis' => QuotationCostItem::BASIS_PER_M3, 'penerima_fee' => 'Mitra Industri Solo'],
            ]
        );
        $q2 = $stateMachine->submit($q2, $roma, 'Pengajuan FS Garmen Palur kapasitas 100.000 m3/bulan.');
        $q2 = $stateMachine->financeApprove($q2, $naning, 'Margin bersih 11,17% (Rp 112,28 jt/bln). Layak dilanjutkan ke Manajemen.', true);
        $q2 = $stateMachine->managementApprove($q2, $gavin, 'Disetujui. Silakan cetak dokumen eksternal untuk klien Garmen Palur.');

        // =========================================================================
        // STATUS 3: DRAFT (Mode Solar, siap diedit/diajukan Pak Roma)
        // =========================================================================
        $pUngaran = Prospect::query()->create([
            'nama' => 'PT Tekstil Ungaran Makmur',
            'bidang_usaha' => 'Industri Tekstil & Dyeing',
            'kota' => 'Kab. Semarang',
            'alamat' => 'Jl. Diponegoro Km 24, Ungaran, Kab. Semarang',
            'lat' => -7.1394000,
            'lng' => 110.4050000,
            'kontak_pic' => 'Bpk. Hendra (Demo)',
            'no_wa' => '0812-0000-0003',
            'created_by' => $roma->id,
        ]);

        $this->createQuotationWithCosts(
            $calculator,
            $stateMachine,
            $roma,
            [
                'nomor' => 'QUO-202612-0003',
                'prospect_id' => $pUngaran->id,
                'judul' => 'Konversi Boiler Solar ke CNG — PT Tekstil Ungaran',
                'lokasi_alamat' => $pUngaran->alamat,
                'lokasi_kota' => $pUngaran->kota,
                'lokasi_lat' => $pUngaran->lat,
                'lokasi_lng' => $pUngaran->lng,
                'jarak_km' => 26.00,
                'jarak_source' => 'manual',
                'input_mode' => Quotation::MODE_FUEL,
                'fuel_reference_id' => $solar->id,
                'fuel_volume_bulan' => 25000,
                'fuel_volume_detail' => 'Boiler 2 shift: ~833 liter/hari x 30 hari',
                'fuel_harga_satuan' => 15500,
                'harga_jual_rp_m3' => 11200,
                'kurs_usd' => 19000,
                'harga_beli_usd_mmbtu' => 9.80,
                'hpp_usd_mmbtu' => 0,
                'faktor_volume' => 27.85,
                'faktor_harga' => 27.85,
                'jam_operasi_hari' => 16,
                'hari_operasi_bulan' => 30,
                'prs_tariff_id' => $prs100->id,
                'solar_mode' => 'otomatis',
                'solar_km_per_liter' => 5,
                'solar_harga_liter' => 6800,
                'solar_uang_makan' => 200000,
                'solar_hari' => 30,
                'solar_jumlah_unit' => 1,
                'catatan_marketing' => 'Draft awal menunggu konfirmasi jam operasi boiler aktual dari klien.',
            ],
            [
                ['kategori' => 'prs', 'nama' => 'Biaya PRS per bulan (100 m3/jam) include gas meter', 'qty' => 1, 'tarif' => 6500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'sewa_gtm', 'nama' => 'Sewa GTM 5 FT (2 Unit)', 'qty' => 2, 'tarif' => 16500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase', 'qty' => 30, 'tarif' => 270720, 'basis' => QuotationCostItem::BASIS_PER_RIT, 'meta_json' => ['use_quotation_solar' => true]],
                ['kategori' => 'fee', 'nama' => 'Fee Rp 150/m3', 'qty' => 1, 'tarif' => 150, 'basis' => QuotationCostItem::BASIS_PER_M3, 'penerima_fee' => 'Mitra Ungaran'],
            ]
        );

        // =========================================================================
        // STATUS 4: DIAJUKAN (Antrian baru masuk Finance)
        // =========================================================================
        $pHotel = Prospect::query()->create([
            'nama' => 'Hotel Pandanaran Indah',
            'bidang_usaha' => 'Perhotelan & Restoran',
            'kota' => 'Semarang',
            'alamat' => 'Jl. Pandanaran No. 88, Semarang Tengah, Semarang',
            'lat' => -6.9862000,
            'lng' => 110.4148000,
            'kontak_pic' => 'Ibu Sari — Chief Engineering (Demo)',
            'no_wa' => '0812-0000-0004',
            'created_by' => $roma->id,
        ]);

        $q4 = $this->createQuotationWithCosts(
            $calculator,
            $stateMachine,
            $roma,
            [
                'nomor' => 'QUO-202612-0004',
                'prospect_id' => $pHotel->id,
                'judul' => 'Konversi LPG Dapur & Water Heater — Hotel Pandanaran',
                'lokasi_alamat' => $pHotel->alamat,
                'lokasi_kota' => $pHotel->kota,
                'lokasi_lat' => $pHotel->lat,
                'lokasi_lng' => $pHotel->lng,
                'jarak_km' => 4.50,
                'jarak_source' => 'manual',
                'input_mode' => Quotation::MODE_FUEL,
                'fuel_reference_id' => $lpg->id,
                'fuel_volume_bulan' => 5200,
                'fuel_volume_detail' => '104 tabung 50 kg per bulan',
                'fuel_harga_satuan' => 21500,
                'harga_jual_rp_m3' => 12500,
                'kurs_usd' => 19000,
                'harga_beli_usd_mmbtu' => 10.50,
                'hpp_usd_mmbtu' => 0,
                'faktor_volume' => 27.85,
                'faktor_harga' => 27.85,
                'jam_operasi_hari' => 18,
                'hari_operasi_bulan' => 30,
                'prs_tariff_id' => $prs100->id,
                'solar_mode' => 'manual',
                'solar_hari' => 30,
                'solar_tarif_harian' => 125000,
                'catatan_marketing' => 'Lokasi dekat kantor pusat, akses pengiriman cradle mudah.',
            ],
            [
                ['kategori' => 'prs', 'nama' => 'Biaya PRS per bulan (100 m3/jam) include gas meter', 'qty' => 1, 'tarif' => 6500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'operator', 'nama' => 'Gaji Operator', 'qty' => 1, 'tarif' => 2500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'sewa_cradle', 'nama' => 'Sewa Cradle 5 FT', 'qty' => 1, 'tarif' => 5500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase (Harian)', 'qty' => 30, 'tarif' => 125000, 'basis' => QuotationCostItem::BASIS_PER_HARI, 'meta_json' => ['use_quotation_solar' => true]],
                ['kategori' => 'fee', 'nama' => 'Fee Rp 150/m3', 'qty' => 1, 'tarif' => 150, 'basis' => QuotationCostItem::BASIS_PER_M3, 'penerima_fee' => 'Mitra Hotel'],
            ]
        );
        $stateMachine->submit($q4, $roma, 'Mohon review Mba Naning untuk penawaran Hotel Pandanaran.');

        // =========================================================================
        // STATUS 5: REVIEW_FINANCE (Sedang diperiksa Mba Naning)
        // =========================================================================
        $pKendal = Prospect::query()->create([
            'nama' => 'PT Pangan Sejahtera Kendal',
            'bidang_usaha' => 'Industri Makanan & Minuman',
            'kota' => 'Kendal',
            'alamat' => 'Kawasan Industri Kendal, Kaliwungu, Kendal',
            'lat' => -6.9379000,
            'lng' => 110.2588000,
            'kontak_pic' => 'Bpk. Agus Plant Manager (Demo)',
            'no_wa' => '0812-0000-0005',
            'created_by' => $rina->id,
        ]);

        $q5 = $this->createQuotationWithCosts(
            $calculator,
            $stateMachine,
            $rina,
            [
                'nomor' => 'QUO-202612-0005',
                'prospect_id' => $pKendal->id,
                'judul' => 'Suplai CNG Oven & Boiler — PT Pangan Sejahtera Kendal',
                'lokasi_alamat' => $pKendal->alamat,
                'lokasi_kota' => $pKendal->kota,
                'lokasi_lat' => $pKendal->lat,
                'lokasi_lng' => $pKendal->lng,
                'jarak_km' => 34.00,
                'jarak_source' => 'manual',
                'input_mode' => Quotation::MODE_FUEL,
                'fuel_reference_id' => $solar->id,
                'fuel_volume_bulan' => 45000,
                'fuel_volume_detail' => '1.500 liter/hari x 30 hari',
                'fuel_harga_satuan' => 16000,
                'harga_jual_rp_m3' => 10800,
                'kurs_usd' => 19500,
                'harga_beli_usd_mmbtu' => 9.10,
                'hpp_usd_mmbtu' => 0.25,
                'faktor_volume' => 27.85,
                'faktor_harga' => 27.85,
                'jam_operasi_hari' => 16,
                'hari_operasi_bulan' => 30,
                'prs_tariff_id' => $prs250->id,
                'solar_mode' => 'otomatis',
                'solar_km_per_liter' => 5,
                'solar_harga_liter' => 6800,
                'solar_uang_makan' => 200000,
                'solar_hari' => 30,
                'solar_jumlah_unit' => 2,
                'catatan_marketing' => 'Klien membutuhkan kepastian suplai 24/7 untuk lini produksi makanan.',
            ],
            [
                ['kategori' => 'prs', 'nama' => 'Biaya PRS per bulan (250 m3/jam) include gas meter', 'qty' => 1, 'tarif' => 9500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'sewa_gtm', 'nama' => 'Sewa GTM 10 FT (2 Unit)', 'qty' => 2, 'tarif' => 27500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase', 'qty' => 60, 'tarif' => 292480, 'basis' => QuotationCostItem::BASIS_PER_RIT, 'meta_json' => ['use_quotation_solar' => true]],
                ['kategori' => 'toll', 'nama' => 'Toll Semarang - Kaliwungu', 'qty' => 30, 'tarif' => 85000, 'basis' => QuotationCostItem::BASIS_PER_RIT],
                ['kategori' => 'fee', 'nama' => 'Fee Rp 100/m3', 'qty' => 1, 'tarif' => 100, 'basis' => QuotationCostItem::BASIS_PER_M3, 'penerima_fee' => 'Mitra Kawasan Kendal'],
            ]
        );
        $q5 = $stateMachine->submit($q5, $rina, 'Pengajuan dari tim marketing untuk PT Pangan Sejahtera Kendal.');
        $stateMachine->startFinanceReview($q5, $naning, 'Sedang verifikasi tarif toll dan sewa GTM 2 unit.');

        // =========================================================================
        // STATUS 6: REVISI (Menunjukkan versi v1 read-only yang butuh revisi -> bisa buat v2!)
        // =========================================================================
        $pDemak = Prospect::query()->create([
            'nama' => 'PT Keramik Demak Sentosa',
            'bidang_usaha' => 'Industri Keramik & Bahan Bangunan',
            'kota' => 'Demak',
            'alamat' => 'Jl. Raya Semarang - Demak Km 14, Sayung, Demak',
            'lat' => -6.9410000,
            'lng' => 110.5015000,
            'kontak_pic' => 'Bpk. Wahyu (Demo)',
            'no_wa' => '0812-0000-0006',
            'created_by' => $roma->id,
        ]);

        $q6 = $this->createQuotationWithCosts(
            $calculator,
            $stateMachine,
            $roma,
            [
                'nomor' => 'QUO-202612-0006',
                'prospect_id' => $pDemak->id,
                'judul' => 'Suplai CNG Kiln — PT Keramik Demak Sentosa',
                'lokasi_alamat' => $pDemak->alamat,
                'lokasi_kota' => $pDemak->kota,
                'lokasi_lat' => $pDemak->lat,
                'lokasi_lng' => $pDemak->lng,
                'jarak_km' => 18.00,
                'jarak_source' => 'manual',
                'input_mode' => Quotation::MODE_CNG_DIRECT,
                'cng_m3_input' => 35000,
                'harga_jual_rp_m3' => 9800,
                'kurs_usd' => 19500,
                'harga_beli_usd_mmbtu' => 9.80,
                'hpp_usd_mmbtu' => 0,
                'faktor_volume' => 27.85,
                'faktor_harga' => 27.85,
                'jam_operasi_hari' => 24,
                'hari_operasi_bulan' => 30,
                'prs_tariff_id' => $prs100->id,
                'solar_mode' => 'otomatis',
                'solar_km_per_liter' => 5,
                'solar_harga_liter' => 6800,
                'solar_uang_makan' => 200000,
                'solar_hari' => 30,
                'solar_jumlah_unit' => 2,
                'catatan_marketing' => 'Penawaran awal kiln keramik.',
            ],
            [
                ['kategori' => 'prs', 'nama' => 'Biaya PRS per bulan (100 m3/jam) include gas meter', 'qty' => 1, 'tarif' => 6500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'sewa_gtm', 'nama' => 'Sewa GTM 10 FT (2 Unit)', 'qty' => 2, 'tarif' => 27500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase', 'qty' => 60, 'tarif' => 248960, 'basis' => QuotationCostItem::BASIS_PER_RIT, 'meta_json' => ['use_quotation_solar' => true]],
                ['kategori' => 'fee', 'nama' => 'Fee Rp 150/m3', 'qty' => 1, 'tarif' => 150, 'basis' => QuotationCostItem::BASIS_PER_M3, 'penerima_fee' => 'Mitra Demak'],
            ]
        );
        $q6 = $stateMachine->submit($q6, $roma, 'Pengajuan awal v1 PT Keramik Demak Sentosa.');
        $stateMachine->financeRequestRevision(
            $q6,
            $naning,
            'Harga jual Rp 9.800/m3 terlalu tipis dengan sewa 2 GTM 10 FT sehingga margin mendekati minus. Mohon naikkan harga jual minimal Rp 10.600/m3 atau kurangi unit GTM pada revisi v2.'
        );

        // =========================================================================
        // STATUS 7: ACC_FINANCE (Sudah ACC Finance, menunggu diteruskan ke Manajemen)
        // =========================================================================
        $pSalatiga = Prospect::query()->create([
            'nama' => 'RS Harapan Medika Salatiga',
            'bidang_usaha' => 'Rumah Sakit Swasta',
            'kota' => 'Salatiga',
            'alamat' => 'Jl. Jenderal Sudirman No. 112, Salatiga',
            'lat' => -7.3305000,
            'lng' => 110.5084000,
            'kontak_pic' => 'Bpk. Budi — Kabag Umum (Demo)',
            'no_wa' => '0812-0000-0007',
            'created_by' => $roma->id,
        ]);

        $q7 = $this->createQuotationWithCosts(
            $calculator,
            $stateMachine,
            $roma,
            [
                'nomor' => 'QUO-202612-0007',
                'prospect_id' => $pSalatiga->id,
                'judul' => 'Konversi LPG ke CNG — RS Harapan Medika Salatiga',
                'lokasi_alamat' => $pSalatiga->alamat,
                'lokasi_kota' => $pSalatiga->kota,
                'lokasi_lat' => $pSalatiga->lat,
                'lokasi_lng' => $pSalatiga->lng,
                'jarak_km' => 48.00,
                'jarak_source' => 'manual',
                'input_mode' => Quotation::MODE_FUEL,
                'fuel_reference_id' => $lpg->id,
                'fuel_volume_bulan' => 4800,
                'fuel_volume_detail' => '96 tabung 50 kg per bulan',
                'fuel_harga_satuan' => 22500,
                'harga_jual_rp_m3' => 13000,
                'kurs_usd' => 19000,
                'harga_beli_usd_mmbtu' => 10.50,
                'hpp_usd_mmbtu' => 0,
                'faktor_volume' => 27.85,
                'faktor_harga' => 27.85,
                'jam_operasi_hari' => 24,
                'hari_operasi_bulan' => 30,
                'prs_tariff_id' => $prs100->id,
                'solar_mode' => 'manual',
                'solar_hari' => 30,
                'solar_tarif_harian' => 180000,
                'catatan_marketing' => 'Estimasi penghematan sangat baik untuk klien RS.',
            ],
            [
                ['kategori' => 'prs', 'nama' => 'Biaya PRS per bulan (100 m3/jam) include gas meter', 'qty' => 1, 'tarif' => 6500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'operator', 'nama' => 'Gaji Operator', 'qty' => 1, 'tarif' => 2500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'sewa_cradle', 'nama' => 'Sewa Cradle 5 FT', 'qty' => 1, 'tarif' => 5500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase (Harian)', 'qty' => 30, 'tarif' => 180000, 'basis' => QuotationCostItem::BASIS_PER_HARI, 'meta_json' => ['use_quotation_solar' => true]],
                ['kategori' => 'fee', 'nama' => 'Fee Rp 150/m3', 'qty' => 1, 'tarif' => 150, 'basis' => QuotationCostItem::BASIS_PER_M3, 'penerima_fee' => 'Mitra Salatiga'],
            ]
        );
        $q7 = $stateMachine->submit($q7, $roma, 'Pengajuan RS Harapan Medika Salatiga.');
        $stateMachine->financeApprove($q7, $naning, 'ACC Finance, siap diteruskan ke antrian Manajemen.', false);

        // =========================================================================
        // STATUS 8: DITOLAK (Contoh Batu Bara dengan PENGHEMATAN KLIEN NEGATIF!)
        // =========================================================================
        $pKlaten = Prospect::query()->create([
            'nama' => 'PT Logam Jaya Klaten',
            'bidang_usaha' => 'Peleburan & Pemanasan Logam',
            'kota' => 'Klaten',
            'alamat' => 'Jl. Raya Solo - Yogyakarta Km 28, Ceper, Klaten',
            'lat' => -7.6852000,
            'lng' => 110.6754000,
            'kontak_pic' => 'Bpk. Darmo (Demo)',
            'no_wa' => '0812-0000-0008',
            'created_by' => $rina->id,
        ]);

        $q8 = $this->createQuotationWithCosts(
            $calculator,
            $stateMachine,
            $rina,
            [
                'nomor' => 'QUO-202612-0008',
                'prospect_id' => $pKlaten->id,
                'judul' => 'Studi Konversi Batu Bara ke CNG — PT Logam Jaya Klaten',
                'lokasi_alamat' => $pKlaten->alamat,
                'lokasi_kota' => $pKlaten->kota,
                'lokasi_lat' => $pKlaten->lat,
                'lokasi_lng' => $pKlaten->lng,
                'jarak_km' => 102.00,
                'jarak_source' => 'manual',
                'input_mode' => Quotation::MODE_FUEL,
                'fuel_reference_id' => $batuBara->id,
                'fuel_volume_bulan' => 100,
                'fuel_volume_detail' => '100 ton batu bara per bulan',
                'fuel_harga_satuan' => 1650000,
                'harga_jual_rp_m3' => 10500,
                'kurs_usd' => 19500,
                'harga_beli_usd_mmbtu' => 9.00,
                'hpp_usd_mmbtu' => 0,
                'faktor_volume' => 27.85,
                'faktor_harga' => 27.85,
                'jam_operasi_hari' => 16,
                'hari_operasi_bulan' => 30,
                'prs_tariff_id' => $prs250->id,
                'solar_mode' => 'otomatis',
                'solar_km_per_liter' => 5,
                'solar_harga_liter' => 6800,
                'solar_uang_makan' => 250000,
                'solar_hari' => 30,
                'solar_jumlah_unit' => 2,
                'catatan_marketing' => 'Studi awal konversi batu bara ke CNG untuk kebutuhan emisi bersih.',
            ],
            [
                ['kategori' => 'prs', 'nama' => 'Biaya PRS per bulan (250 m3/jam) include gas meter', 'qty' => 1, 'tarif' => 9500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'sewa_gtm', 'nama' => 'Sewa GTM 10 FT (3 Unit)', 'qty' => 3, 'tarif' => 27500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN],
                ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase', 'qty' => 60, 'tarif' => 527440, 'basis' => QuotationCostItem::BASIS_PER_RIT, 'meta_json' => ['use_quotation_solar' => true]],
                ['kategori' => 'toll', 'nama' => 'Toll', 'qty' => 20, 'tarif' => 250000, 'basis' => QuotationCostItem::BASIS_PER_RIT],
                ['kategori' => 'fee', 'nama' => 'Fee Rp 100/m3', 'qty' => 1, 'tarif' => 100, 'basis' => QuotationCostItem::BASIS_PER_M3, 'penerima_fee' => 'Mitra Klaten'],
            ]
        );
        $q8 = $stateMachine->submit($q8, $rina, 'Mohon evaluasi kelayakan konversi batu bara.');
        $q8 = $stateMachine->financeApprove($q8, $naning, 'Secara margin internal positif, namun biaya CNG klien jauh lebih tinggi dibanding batu bara (penghematan klien negatif). Eskalasi ke Manajemen.', true);
        $stateMachine->managementReject($q8, $gavin, 'Ditolak karena selisih biaya terhadap batu bara terlalu besar (penghematan klien negatif). Fokuskan prospek pada pengguna LPG/Solar.');
    }

    private function createQuotationWithCosts(
        QuotationCalculatorService $calculator,
        QuotationStateMachine $stateMachine,
        User $creator,
        array $attributes,
        array $costItems
    ): Quotation {
        $quotation = new Quotation(array_merge([
            'version' => 1,
            'is_latest_version' => true,
            'status' => Quotation::STATUS_DRAFT,
            'created_by' => $creator->id,
            'is_price_final' => false,
            'hpp_usd_mmbtu' => 0,
            'solar_km_per_liter' => 5,
            'solar_harga_liter' => 6800,
            'solar_uang_makan' => 250000,
            'solar_hari' => 30,
            'solar_jumlah_unit' => 1,
            'solar_tarif_harian' => 0,
        ], $attributes));

        $quotation->save();
        $quotation->update(['root_id' => $quotation->id]);

        $quotation->load('fuelReference');
        $calc = $calculator->calculateForQuotation($quotation, $costItems);
        $calculator->applyToQuotation($quotation, $calc);
        $quotation->save();

        foreach ($calc['cost_items'] as $idx => $item) {
            $quotation->costItems()->create(array_merge($item, ['sort_order' => $idx + 1]));
        }

        $stateMachine->recordInitialDraft($quotation, $creator);

        return $quotation->fresh(['costItems', 'events', 'prospect', 'fuelReference', 'prsTariff']);
    }
}
