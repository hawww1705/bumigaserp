<?php

namespace Database\Seeders;

use App\Models\CostTemplate;
use App\Models\FuelReference;
use App\Models\PrsTariff;
use App\Models\QuotationCostItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pengguna contoh per peran
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@bumigas.local'],
            [
                'name' => 'Admin Sistem',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'jabatan' => 'Administrator ERP',
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'roma@bumigas.local'],
            [
                'name' => 'Pak Roma',
                'password' => Hash::make('password'),
                'role' => User::ROLE_MARKETING,
                'jabatan' => 'Senior Marketing CNG',
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'rina@bumigas.local'],
            [
                'name' => 'Rina Marketing',
                'password' => Hash::make('password'),
                'role' => User::ROLE_MARKETING,
                'jabatan' => 'Account Executive CNG',
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'naning@bumigas.local'],
            [
                'name' => 'Mba Naning',
                'password' => Hash::make('password'),
                'role' => User::ROLE_FINANCE,
                'jabatan' => 'Finance & Feasibility Lead',
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'gavin@bumigas.local'],
            [
                'name' => 'Mas Gavin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_MANAGEMENT,
                'jabatan' => 'Manajemen / Approver',
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'reza@bumigas.local'],
            [
                'name' => 'Pak Reza',
                'password' => Hash::make('password'),
                'role' => User::ROLE_MANAGEMENT,
                'jabatan' => 'Direksi / Approver',
                'is_active' => true,
            ]
        );

        // 2. Pengaturan sistem (identitas perusahaan & seluruh asumsi terbuka yang dapat diubah)
        $settings = [
            // Identitas perusahaan (diambil dari kop resmi yang terlampir, dapat diedit di Pengaturan)
            ['key' => 'company_name', 'value' => 'PT BUMIGAS MITRA SEJAHTERA', 'type' => 'string', 'group' => 'perusahaan', 'label' => 'Nama Perusahaan', 'description' => 'Tampil pada kop penawaran internal dan eksternal.'],
            ['key' => 'company_address_line_1', 'value' => 'Gedung Menara Suara Merdeka lantai 9', 'type' => 'string', 'group' => 'perusahaan', 'label' => 'Alamat Baris 1', 'description' => 'Gedung / komplek kantor perusahaan.'],
            ['key' => 'company_address_line_2', 'value' => 'Jln. Pandanaran no. 30 Semarang, Kode Pos 50134', 'type' => 'string', 'group' => 'perusahaan', 'label' => 'Alamat Baris 2', 'description' => 'Jalan, kota, dan kode pos perusahaan.'],
            ['key' => 'company_phone', 'value' => '024-8448 777', 'type' => 'string', 'group' => 'perusahaan', 'label' => 'Telepon Perusahaan', 'description' => 'Nomor telepon resmi pada kop dokumen.'],
            ['key' => 'company_fax', 'value' => '024-8411 125', 'type' => 'string', 'group' => 'perusahaan', 'label' => 'Fax Perusahaan', 'description' => 'Nomor fax resmi pada kop dokumen.'],
            ['key' => 'company_email', 'value' => '', 'type' => 'string', 'group' => 'perusahaan', 'label' => 'Email Perusahaan (Opsional)', 'description' => 'Kosongkan bila tidak ingin ditampilkan di kop dokumen.'],

            // Titik asal / Mother Station (Google Maps)
            ['key' => 'origin_name', 'value' => 'Kantor / Mother Station Bumigas', 'type' => 'string', 'group' => 'maps', 'label' => 'Nama Titik Asal', 'description' => 'Nama mother station / titik keberangkatan armada GTM.'],
            ['key' => 'origin_address', 'value' => 'Jln. Pandanaran no. 30 Semarang, Kode Pos 50134', 'type' => 'string', 'group' => 'maps', 'label' => 'Alamat Titik Asal', 'description' => 'Alamat titik asal untuk perhitungan rute Google Maps.'],
            ['key' => 'origin_lat', 'value' => '-6.9844800', 'type' => 'decimal', 'group' => 'maps', 'label' => 'Latitude Titik Asal', 'description' => 'Koordinat lintang titik asal (Mother Station).'],
            ['key' => 'origin_lng', 'value' => '110.4170100', 'type' => 'decimal', 'group' => 'maps', 'label' => 'Longitude Titik Asal', 'description' => 'Koordinat bujur titik asal (Mother Station).'],

            // Default perhitungan
            ['key' => 'default_kurs_usd', 'value' => '19000', 'type' => 'decimal', 'group' => 'perhitungan', 'label' => 'Kurs USD Default (Rp)', 'description' => 'Kurs default saat membuat penawaran baru.'],
            ['key' => 'default_faktor_volume', 'value' => '27.85', 'type' => 'decimal', 'group' => 'perhitungan', 'label' => 'Faktor Volume Default (m3/MMBTU)', 'description' => 'Asumsi #1: default 27,85 m3/MMBTU. Dapat di-override per penawaran bila diizinkan.'],
            ['key' => 'default_faktor_harga', 'value' => '27.85', 'type' => 'decimal', 'group' => 'perhitungan', 'label' => 'Faktor Harga Default (m3/MMBTU)', 'description' => 'Asumsi #1: default 27,85 m3/MMBTU (Excel memakai 27,75 / 27,84 / 27,85 / 28).'],
            ['key' => 'allow_per_quotation_factor_override', 'value' => '1', 'type' => 'boolean', 'group' => 'asumsi', 'label' => 'Izinkan Override Faktor m3/MMBTU per Penawaran', 'description' => 'Asumsi #1: aktifkan agar marketing/finance bisa menyesuaikan faktor volume & harga per kasus.'],

            // Default logistik & operasional
            ['key' => 'default_harga_solar', 'value' => '6800', 'type' => 'decimal', 'group' => 'logistik', 'label' => 'Harga Solar Default (Rp/liter)', 'description' => 'Harga solar untuk rumus ritase otomatis (default Rp 6.800/liter).'],
            ['key' => 'default_km_per_liter', 'value' => '5', 'type' => 'decimal', 'group' => 'logistik', 'label' => 'Konsumsi BBM Default (km/liter)', 'description' => 'Rasio konsumsi BBM truk GTM (default 5 km/liter).'],
            ['key' => 'default_uang_makan', 'value' => '250000', 'type' => 'decimal', 'group' => 'logistik', 'label' => 'Uang Makan per Rit Default (Rp)', 'description' => 'Uang makan/ritase per perjalanan pulang-pergi.'],
            ['key' => 'default_hari_operasi', 'value' => '30', 'type' => 'integer', 'group' => 'logistik', 'label' => 'Hari Operasi per Bulan Default', 'description' => 'Default 30 hari/bulan untuk perhitungan ritase dan kapasitas PRS.'],
            ['key' => 'default_jam_operasi', 'value' => '8', 'type' => 'decimal', 'group' => 'logistik', 'label' => 'Jam Operasi per Hari Default', 'description' => 'Default 8 jam/hari (industri); RS bisa 24 jam/hari.'],

            // Asumsi terbuka lainnya (#2, #3, #4, #5, #6, #7)
            ['key' => 'gtm_cost_basis_label', 'value' => 'Sewa / Cicilan per Bulan', 'type' => 'string', 'group' => 'asumsi', 'label' => 'Label Basis Biaya GTM', 'description' => 'Asumsi #2: GTM 10FT 5 unit x 27,5 juta dianggap biaya sewa/cicilan per bulan.'],
            ['key' => 'solar_multiplier_label', 'value' => 'Jumlah Unit / Rit per Hari', 'type' => 'string', 'group' => 'asumsi', 'label' => 'Label Pengali Solar & Ritase', 'description' => 'Asumsi #3: pengali "x4" pada rumus Palur dapat dilabeli ulang sesuai standar operasional.'],
            ['key' => 'ppn_enabled', 'value' => '0', 'type' => 'boolean', 'group' => 'asumsi', 'label' => 'Sertakan PPN dalam Perhitungan', 'description' => 'Asumsi #4: default mati (omzet, margin, dan penghematan dihitung tanpa PPN).'],
            ['key' => 'fee_treatment_note', 'value' => 'Biaya operasional perusahaan (bukan pengurang harga jual)', 'type' => 'string', 'group' => 'asumsi', 'label' => 'Perlakuan Fee per m3', 'description' => 'Asumsi #5: fee per m3 dicatat sebagai item biaya operasional perusahaan.'],
            ['key' => 'take_or_pay_enabled', 'value' => '0', 'type' => 'boolean', 'group' => 'asumsi', 'label' => 'Aktifkan Klausul Volume Minimum (Take-or-Pay)', 'description' => 'Asumsi #6: default mati karena belum ada di Excel saat ini.'],
            ['key' => 'take_or_pay_min_percent', 'value' => '80', 'type' => 'decimal', 'group' => 'asumsi', 'label' => 'Persentase Minimum Take-or-Pay (%)', 'description' => 'Persentase volume minimum bila fitur take-or-pay diaktifkan.'],
            ['key' => 'internal_view_roles', 'value' => json_encode([User::ROLE_MARKETING, User::ROLE_FINANCE, User::ROLE_MANAGEMENT, User::ROLE_ADMIN]), 'type' => 'json', 'group' => 'izin', 'label' => 'Peran yang Boleh Melihat Angka Internal', 'description' => 'Asumsi #7: atur peran mana saja yang boleh melihat harga beli, biaya, margin, untung, dan break-even.'],
        ];

        foreach ($settings as $row) {
            Setting::query()->updateOrCreate(
                ['key' => $row['key']],
                array_merge($row, ['updated_by' => $admin->id])
            );
        }
        Setting::clearCache();

        // 3. Tabel referensi bahan bakar TETAP (hanya admin/manajemen yang boleh mengubah, dengan audit)
        $fuels = [
            ['code' => 'lpg', 'nama' => 'LPG', 'satuan' => 'kg', 'btu_per_unit' => '44176.0000', 'keterangan' => 'Nilai kalor standar LPG (44.176 BTU/kg)'],
            ['code' => 'solar', 'nama' => 'Solar (HSD / Biosolar)', 'satuan' => 'liter', 'btu_per_unit' => '38975.0000', 'keterangan' => 'Nilai kalor standar Solar (38.975 BTU/liter)'],
            ['code' => 'batu_bara', 'nama' => 'Batu Bara', 'satuan' => 'ton', 'btu_per_unit' => '19546000.0000', 'keterangan' => 'Nilai kalor standar Batu Bara (19.546.000 BTU/ton)'],
        ];

        foreach ($fuels as $fuel) {
            FuelReference::query()->updateOrCreate(
                ['code' => $fuel['code']],
                array_merge($fuel, ['is_active' => true, 'updated_by' => $admin->id])
            );
        }

        // 4. Master tarif PRS (editable)
        $prs100 = PrsTariff::query()->updateOrCreate(
            ['nama' => 'PRS 100 m3/jam (incl. gas meter)'],
            [
                'kapasitas_m3_jam' => 100,
                'tarif_bulanan' => 6500000,
                'include_gas_meter' => true,
                'keterangan' => 'Cocok untuk rumah sakit, hotel, dan industri kecil-menengah (<= 100 m3/jam).',
                'is_active' => true,
            ]
        );

        PrsTariff::query()->updateOrCreate(
            ['nama' => 'PRS 250 m3/jam (incl. gas meter)'],
            [
                'kapasitas_m3_jam' => 250,
                'tarif_bulanan' => 9500000,
                'include_gas_meter' => true,
                'keterangan' => 'Kapasitas menengah (101 - 250 m3/jam).',
                'is_active' => true,
            ]
        );

        $prs500 = PrsTariff::query()->updateOrCreate(
            ['nama' => 'PRS 500 m3/jam (incl. gas meter)'],
            [
                'kapasitas_m3_jam' => 500,
                'tarif_bulanan' => 12500000,
                'include_gas_meter' => true,
                'keterangan' => 'Cocok untuk pabrik / garmen / industri skala besar (hingga 500 m3/jam).',
                'is_active' => true,
            ]
        );

        // 5. Template biaya siap pakai
        $tplRs = CostTemplate::query()->updateOrCreate(
            ['nama' => 'Template Rumah Sakit / Hotel (Cradle 5 FT + Ritase Harian)'],
            [
                'deskripsi' => 'Struktur biaya standar seperti FS RS. Wongsonegoro: PRS 100 m3/jam, operator, cradle 5 FT, ritase harian manual, dan fee Rp 200/m3.',
                'prs_tariff_id' => $prs100->id,
                'solar_mode' => 'manual',
                'is_active' => true,
                'created_by' => $admin->id,
            ]
        );
        $tplRs->items()->delete();
        $tplRs->items()->createMany([
            ['kategori' => 'prs', 'nama' => 'Biaya PRS per bulan (100 m3/jam) include gas meter', 'qty' => 1, 'tarif' => 6500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN, 'sort_order' => 1],
            ['kategori' => 'operator', 'nama' => 'Gaji Operator', 'qty' => 1, 'tarif' => 2500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN, 'sort_order' => 2],
            ['kategori' => 'sewa_cradle', 'nama' => 'Sewa Cradle 5 FT', 'qty' => 1, 'tarif' => 5500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN, 'sort_order' => 3],
            ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase (Harian)', 'qty' => 30, 'tarif' => 150000, 'basis' => QuotationCostItem::BASIS_PER_HARI, 'meta_json' => ['use_quotation_solar' => true], 'sort_order' => 4],
            ['kategori' => 'fee', 'nama' => 'Fee Rp 200/m3', 'qty' => 1, 'tarif' => 200, 'basis' => QuotationCostItem::BASIS_PER_M3, 'penerima_fee' => 'Mitra / Referral', 'sort_order' => 5],
        ]);

        $tplIndustri = CostTemplate::query()->updateOrCreate(
            ['nama' => 'Template Industri Besar / Pabrik (GTM 10 FT + Solar Otomatis)'],
            [
                'deskripsi' => 'Struktur biaya standar seperti Garmen Palur: PRS 500 m3/jam, sewa GTM 10 FT, solar & ritase otomatis berbasis jarak km, toll manual, dan fee Rp 100/m3.',
                'prs_tariff_id' => $prs500->id,
                'solar_mode' => 'otomatis',
                'is_active' => true,
                'created_by' => $admin->id,
            ]
        );
        $tplIndustri->items()->delete();
        $tplIndustri->items()->createMany([
            ['kategori' => 'prs', 'nama' => 'Biaya PRS per bulan (500 m3/jam) include gas meter', 'qty' => 1, 'tarif' => 12500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN, 'sort_order' => 1],
            ['kategori' => 'sewa_gtm', 'nama' => 'GTM 10 FT 5 Unit @27.500.000', 'qty' => 5, 'tarif' => 27500000, 'basis' => QuotationCostItem::BASIS_PER_BULAN, 'sort_order' => 2],
            ['kategori' => 'solar_ritase', 'nama' => 'Solar & Ritase', 'qty' => 120, 'tarif' => 930000, 'basis' => QuotationCostItem::BASIS_PER_RIT, 'meta_json' => ['use_quotation_solar' => true], 'sort_order' => 3],
            ['kategori' => 'toll', 'nama' => 'Toll', 'qty' => 15, 'tarif' => 500000, 'basis' => QuotationCostItem::BASIS_PER_RIT, 'sort_order' => 4],
            ['kategori' => 'fee', 'nama' => 'Fee Rp 100/m3', 'qty' => 1, 'tarif' => 100, 'basis' => QuotationCostItem::BASIS_PER_M3, 'penerima_fee' => 'Mitra / Referral', 'sort_order' => 5],
        ]);
    }
}
